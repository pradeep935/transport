<?php

namespace App\Services;

use App\Models\City;
use App\Models\Master;
use App\Models\ServiceSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Fetches a driver's details from an Aadhaar lookup service, set up and switched on in the admin panel.
 * The service gets {"aadhaar_number", "client_id"} with the key as a bearer token and answers
 * {"data": {"full_name", "dob", "gender", "father_name", "address": {"line", "district", "state", "pincode"}}}.
 */
final class AadhaarLookup
{
    private const D = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 2, 3, 4, 0, 6, 7, 8, 9, 5], [2, 3, 4, 0, 1, 7, 8, 9, 5, 6], [3, 4, 0, 1, 2, 8, 9, 5, 6, 7], [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
        [5, 9, 8, 7, 6, 0, 4, 3, 2, 1], [6, 5, 9, 8, 7, 1, 0, 4, 3, 2], [7, 6, 5, 9, 8, 2, 1, 0, 4, 3], [8, 7, 6, 5, 9, 3, 2, 1, 0, 4], [9, 8, 7, 6, 5, 4, 3, 2, 1, 0],
    ];

    private const P = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [1, 5, 7, 6, 2, 8, 3, 0, 9, 4], [5, 8, 0, 3, 7, 9, 6, 1, 4, 2], [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
        [9, 4, 5, 3, 1, 2, 6, 8, 7, 0], [4, 2, 8, 6, 5, 7, 3, 9, 0, 1], [2, 7, 9, 3, 8, 0, 6, 4, 1, 5], [7, 0, 4, 6, 9, 1, 3, 2, 5, 8],
    ];

    /** Whether the admin has switched the lookup on and filled in its address and key. */
    public static function ready(): bool
    {
        $settings = ServiceSetting::active('aadhaar');

        return ! empty($settings['base_url']) && ! empty($settings['api_key']);
    }

    /** Twelve digits with a correct check digit, so typing mistakes never reach the paid service. */
    public static function isValidNumber(string $number): bool
    {
        if (! preg_match('/^[2-9]\d{11}$/', $number)) {
            return false;
        }

        $check = 0;

        foreach (array_reverse(str_split($number)) as $i => $digit) {
            $check = self::D[$check][self::P[$i % 8][(int) $digit]];
        }

        return $check === 0;
    }

    /**
     * Answers of the personal details step, ready to save.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException with a message fit for the driver.
     */
    public function fetch(string $number): array
    {
        $settings = ServiceSetting::active('aadhaar');

        try {
            $response = Http::withToken($settings['api_key'])->acceptJson()->timeout(20)
                ->post($settings['base_url'], ['aadhaar_number' => $number, 'client_id' => $settings['client_id'] ?? null]);
        } catch (Throwable $e) {
            report($e);

            throw new RuntimeException('The Aadhaar service could not be reached. Try again in a moment.');
        }

        $data = $response->json('data');

        if (! $response->successful() || ! is_array($data) || empty($data['full_name'])) {
            throw new RuntimeException('No details were found for this Aadhaar number. Check it and try again.');
        }

        return $this->answers($data);
    }

    /** @return array<string, mixed> */
    private function answers(array $data): array
    {
        $words = preg_split('/\s+/', trim($data['full_name']));
        $last = count($words) > 1 ? array_pop($words) : '';
        $first = array_shift($words);
        $address = (array) ($data['address'] ?? []);
        $stateId = Master::idByName('states', (string) ($address['state'] ?? ''));
        $gender = strtolower(substr((string) ($data['gender'] ?? ''), 0, 1));
        $dob = strtotime(str_replace('/', '-', (string) ($data['dob'] ?? '')));

        return array_filter([
            'first_name' => $first, 'middle_name' => implode(' ', $words), 'last_name' => $last,
            'dob' => $dob ? date('Y-m-d', $dob) : null,
            'gender_id' => Master::idByCode('genders', ['m' => 'male', 'f' => 'female'][$gender] ?? 'other'),
            'guardian_name' => $data['father_name'] ?? null,
            'current_address' => $address['line'] ?? null,
            'state_id' => $stateId, 'city_id' => $stateId ? City::idByName($stateId, (string) ($address['district'] ?? '')) : null,
            'pincode' => $address['pincode'] ?? null,
        ], fn ($value) => $value !== null && $value !== '');
    }
}

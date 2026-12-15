<?php

namespace App\Services;

use App\Models\Master;
use App\Models\ServiceSetting;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Fetches a driving licence from a lookup service, set up and switched on in the admin panel.
 * The service gets {"dl_number", "dob", "client_id"} with the key as a bearer token and answers
 * {"data": {"state", "issuing_authority", "licence_type", "issue_date", "expiry_date", "vehicle_classes"}}.
 */
final class LicenceLookup
{
    /** Whether the admin has switched the lookup on and filled in its address and key. */
    public static function ready(): bool
    {
        $settings = ServiceSetting::active('licence');

        return ! empty($settings['base_url']) && ! empty($settings['api_key']);
    }

    /**
     * Answers of the licence step, ready to save.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException with a message fit for the driver.
     */
    public function fetch(string $number, string $dob): array
    {
        $settings = ServiceSetting::active('licence');

        try {
            $response = Http::withToken($settings['api_key'])->acceptJson()->timeout(20)
                ->post($settings['base_url'], ['dl_number' => $number, 'dob' => date('Y-m-d', strtotime($dob)), 'client_id' => $settings['client_id'] ?? null]);
        } catch (Throwable $e) {
            report($e);

            throw new RuntimeException('The licence service could not be reached. Try again in a moment.');
        }

        $data = $response->json('data');
        $answers = $response->successful() && is_array($data) ? $this->answers($data) : [];

        if (! $answers) {
            throw new RuntimeException('No details were found for this licence number. Check it and try again.');
        }

        return $answers;
    }

    /** @return array<string, mixed> */
    private function answers(array $data): array
    {
        $type = strtolower((string) ($data['licence_type'] ?? ''));
        $issued = strtotime(str_replace('/', '-', (string) ($data['issue_date'] ?? '')));
        $expires = strtotime(str_replace('/', '-', (string) ($data['expiry_date'] ?? '')));
        $classes = $data['vehicle_classes'] ?? '';

        return array_filter([
            'dl_state_id' => Master::idByName('states', (string) ($data['state'] ?? '')),
            'dl_authority' => $data['issuing_authority'] ?? null,
            'dl_type' => str_contains($type, 'non') ? 'Non-Transport' : (str_contains($type, 'transport') ? 'Transport' : null),
            'dl_issue_date' => $issued ? date('Y-m-d', $issued) : null,
            'dl_expiry' => $expires ? date('Y-m-d', $expires) : null,
            'dl_classes' => is_array($classes) ? implode(', ', $classes) : $classes,
        ], fn ($value) => $value !== null && $value !== '');
    }
}

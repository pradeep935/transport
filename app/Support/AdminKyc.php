<?php

namespace App\Support;

use App\Enums\VerificationStatus;
use App\Models\City;
use App\Models\Driver;
use App\Models\DriverLicence;
use App\Models\Master;
use Illuminate\Support\Facades\Crypt;

/** How the admin screens present a person's details, papers and KYC checks. */
final class AdminKyc
{
    public static function driverBlock(Driver $driver): array
    {
        $licence = DriverLicence::forDriver($driver->id);
        $city = City::find($driver->current_city_id);
        $rows = [
            ['Name', trim("{$driver->first_name} {$driver->middle_name} {$driver->last_name}")], ['Driver ID', $driver->public_code],
            ['Date of birth', self::day($driver->dob)], ['Gender', Master::name('genders', $driver->gender_id)], ['Guardian', $driver->guardian_name],
            ['Address', trim("{$driver->current_address}, {$city?->name} {$driver->pincode}", ', ')],
            ['Emergency contact', trim("{$driver->emergency_name} {$driver->emergency_mobile}")],
            ['Licence number', $licence ? rescue(fn () => Crypt::decryptString($licence->number), null, false) : null],
            ['Issuing state', $licence ? Master::name('states', $licence->state_id) : null],
            ['Licence issued', self::day($licence?->issue_date)],
            ['Transport valid until', self::day($licence?->valid_transport)], ['Non-transport valid until', self::day($licence?->valid_non_transport)],
        ];

        return ['title' => 'Driver', 'rows' => array_values(array_filter($rows, fn ($row) => $row[1] !== null && $row[1] !== ''))];
    }

    public static function documents($documents): array
    {
        return $documents->map(fn ($d) => [
            'id' => $d->id, 'type' => $d->name, 'file' => $d->original_name, 'number' => $d->number, 'version' => $d->version,
            'validUpto' => self::day($d->valid_upto), 'expired' => $d->valid_upto && $d->valid_upto < date('Y-m-d'),
            'status' => Master::name('verification_statuses', $d->verification_status_id), 'reason' => $d->rejection_reason,
        ])->all();
    }

    public static function checks($verifications): array
    {
        return $verifications->map(fn ($v) => [
            'id' => $v->id, 'name' => $v->name, 'number' => $v->masked_number,
            'by' => $v->provider === 'manual' ? 'Checked by hand' : $v->provider,
            'status' => Master::name('verification_statuses', $v->verification_status_id),
            'verified' => $v->verification_status_id === VerificationStatus::Verified->value,
            'verifiedOn' => self::day($v->verified_at),
        ])->all();
    }

    private static function day(?string $value): ?string
    {
        return $value ? date('d M Y', strtotime($value)) : null;
    }
}

<?php

namespace App\Support;

use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverLicence;
use App\Models\Master;
use App\Models\Vehicle;

/** What the two driver dashboards show about the person and their vehicle. */
final class DriverData
{
    public static function profile(Driver $driver): array
    {
        $city = Master::name('cities', $driver->current_city_id);

        return [
            'name' => $driver->fullName(), 'id' => $driver->public_code, 'mobile' => $driver->user->mobile, 'email' => $driver->user->email,
            'dob' => $driver->dob ? date('d M Y', strtotime($driver->dob)) : null, 'gender' => Master::name('genders', $driver->gender_id),
            'language' => Master::name('languages', $driver->user->language_id),
            'emergency' => trim(($driver->emergency_name ?? '').' '.($driver->emergency_mobile ?? '')) ?: null,
            'address' => implode(', ', array_filter([$driver->current_address, $city, $driver->pincode])),
        ];
    }

    public static function vehicle(Vehicle $vehicle): array
    {
        return [
            'no' => $vehicle->registration_number, 'type' => Master::name('vehicle_types', $vehicle->vehicle_type_id),
            'body' => Master::name('body_types', $vehicle->body_type_id), 'payload' => (float) $vehicle->payload_tons,
            'status' => Master::name('account_statuses', $vehicle->account_status_id),
        ];
    }

    /** The licence, then the vehicle's papers. */
    public static function documents(Driver $driver, ?Vehicle $vehicle): array
    {
        $licence = DriverLicence::forDriver($driver->id);
        $rows = [self::row('Driving Licence', $licence?->valid_transport ?? $licence?->valid_non_transport, $licence?->verification_status_id)];
        $papers = $vehicle ? Document::where('vehicle_id', $vehicle->id)->whereNull('trip_id')->get()->keyBy('document_type_id') : collect();

        foreach (Document::types('vehicle') as $type) {
            $paper = $papers->get($type->id);
            $rows[] = self::row($type->name, $paper?->valid_upto, $paper?->verification_status_id);
        }

        return $rows;
    }

    private static function row(string $name, ?string $validUpto, ?int $status): array
    {
        $expired = $validUpto && $validUpto < date('Y-m-d');

        return [
            'name' => $name,
            'validUpto' => $validUpto ? date('d M Y', strtotime($validUpto)) : null,
            'status' => $expired ? 'Expired' : ($status ? Master::name('verification_statuses', $status) : 'Not uploaded'),
            'ok' => ! $expired && $status === VerificationStatus::Verified->value,
        ];
    }
}

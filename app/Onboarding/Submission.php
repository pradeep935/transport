<?php

namespace App\Onboarding;

use App\Enums\AccountStatus;
use App\Enums\DutyStatus;
use App\Enums\PartyType;
use App\Enums\VehicleStatus;
use App\Enums\VerificationStatus;
use App\Models\ApprovalRequest;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\DriverLicence;
use App\Models\Master;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Vehicle;
use App\Models\Verification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Turns a finished draft into real records and puts it in the review queue. Safe to run again on resubmission. */
final class Submission
{
    public function __construct(private readonly Onboarding $form) {}

    public function run(): void
    {
        DB::transaction(function () {
            $party = match ($this->form->flow()) {
                'owner' => $this->ownerDriver(),
                'linked' => $this->linkedDriver(),
                'company' => $this->company(PartyType::Transporter, 'WTT'),
                'manufacturer' => $this->company(PartyType::Manufacturer, 'WTM'),
            };

            if ($party) {
                $this->queueForReview($party);
            }

            $this->form->draft->submitted_at = date('Y-m-d H:i:s');
            $this->form->draft->save();
        });
    }

    /** Gives an owner driver a workspace before the registration is finished. Submitting later fills in the rest. */
    public function startDraft(): void
    {
        DB::transaction(function () {
            $name = trim($this->d('first_name').' '.$this->d('last_name'));
            $party = $this->form->driver()?->party;

            if (! $party) {
                $party = Party::create([
                    'party_type_id' => PartyType::OwnerDriver->value, 'display_name' => $name, 'account_status_id' => AccountStatus::Draft->value,
                    'public_code' => Str::random(20), 'referral_code' => strtoupper(Str::random(8)),
                ]);
                $party->update(['public_code' => 'WTD-'.(20000 + $party->id)]);
            }

            $driver = Driver::firstOrNew(['user_id' => $this->form->user->id]);
            $driver->fill([
                'party_id' => $party->id, 'first_name' => $this->d('first_name'), 'middle_name' => $this->d('middle_name'), 'last_name' => $this->d('last_name'),
                'dob' => $this->d('dob'), 'gender_id' => $this->d('gender_id'), 'guardian_name' => $this->d('guardian_name'),
                'current_city_id' => $this->d('city_id'), 'current_address' => $this->d('current_address'), 'pincode' => $this->d('pincode'),
                'account_status_id' => $driver->account_status_id ?? AccountStatus::Draft->value,
                'duty_status_id' => $driver->duty_status_id ?? DutyStatus::Rest->value,
            ]);
            $driver->public_code ??= Str::random(20);
            $driver->save();

            if (strlen($driver->public_code) === 20) {
                $driver->update(['public_code' => 'DRV-'.(20000 + $driver->id)]);
            }
        });
    }

    private function d(string $key, mixed $default = null): mixed
    {
        return $this->form->data($key, $default);
    }

    private function party(PartyType $type, string $prefix, string $name, ?Party $existing): Party
    {
        $values = ['party_type_id' => $type->value, 'display_name' => $name, 'account_status_id' => AccountStatus::PendingReview->value];

        if ($existing) {
            $existing->update($values);

            return $existing;
        }

        $referrer = $this->d('referral_code') ? Party::where('referral_code', $this->d('referral_code'))->value('id') : null;
        $party = Party::create($values + ['public_code' => Str::random(20), 'referral_code' => strtoupper(Str::random(8)), 'referred_by_party_id' => $referrer]);
        $party->update(['public_code' => $prefix.'-'.(20000 + $party->id)]);

        return $party;
    }

    private function driver(?Party $party): Driver
    {
        $parent = null;

        if ($code = $this->d('parent_code')) {
            $matches = OrganizationMember::where('employee_code', $code)->limit(2)->pluck('id');
            $parent = $matches->count() === 1 ? $matches->first() : null;
        }

        $driver = Driver::firstOrNew(['user_id' => $this->form->user->id]);
        $driver->fill([
            'party_id' => $party?->id ?? $driver->party_id,
            'first_name' => $this->d('first_name'), 'middle_name' => $this->d('middle_name'), 'last_name' => $this->d('last_name'),
            'dob' => $this->d('dob'), 'gender_id' => $this->d('gender_id'), 'guardian_name' => $this->d('guardian_name'),
            'current_city_id' => $this->d('city_id'), 'current_address' => $this->d('current_address'),
            'permanent_address' => $this->d('permanent_same') ? $this->d('current_address') : $this->d('permanent_address'),
            'pincode' => $this->d('pincode'), 'emergency_name' => $this->d('emergency_name'), 'emergency_mobile' => $this->d('emergency_mobile'),
            'parent_member_id' => $parent, 'account_status_id' => AccountStatus::PendingReview->value,
            'duty_status_id' => $driver->duty_status_id ?? DutyStatus::Rest->value,
        ]);
        $driver->public_code ??= Str::random(20);
        $driver->save();

        if (strlen($driver->public_code) === 20) {
            $driver->update(['public_code' => 'DRV-'.(20000 + $driver->id)]);
        }

        $number = $this->d('dl_number');
        $transport = $this->d('dl_type') === 'Transport';
        DriverLicence::saveFor($driver->id, [
            'number' => encrypt($number, false), 'number_hash' => Onboarding::hash($number), 'issue_date' => $this->d('dl_issue_date'),
            'valid_transport' => $transport ? $this->d('dl_expiry') : null, 'valid_non_transport' => $transport ? null : $this->d('dl_expiry'),
            'state_id' => $this->d('dl_state_id'), 'verification_status_id' => VerificationStatus::UnderReview->value,
        ]);

        $owner = ['user_id' => $this->form->user->id, 'party_id' => $driver->party_id];
        $this->attach('profile_photo', $owner);
        $this->attach($this->d('id_proof') === 'PAN Card' ? 'pan_card' : 'aadhaar_front', $owner + ($this->d('id_proof') === 'PAN Card' ? ['number' => Onboarding::mask($this->d('pan'))] : []));
        if ($this->d('id_proof') !== 'PAN Card') {
            $this->attach('aadhaar_back', $owner);
        }
        foreach (['dl_front', 'dl_back'] as $field) {
            $this->attach($field, $owner + ['number' => Onboarding::mask($number), 'valid_upto' => $this->d('dl_expiry')]);
        }
        $driver->update(['photo_document_id' => $this->d('docs.profile_photo')]);
        Verification::queue('dl', Onboarding::mask($number), ['user_id' => $this->form->user->id]);

        return $driver;
    }

    private function ownerDriver(): Party
    {
        $name = trim($this->d('first_name').' '.$this->d('last_name'));
        $party = $this->party(PartyType::OwnerDriver, 'WTD', $name, $this->form->driver()?->party);
        $this->driver($party);

        $vehicle = Vehicle::firstOrNew(['owner_party_id' => $party->id]);
        $vehicle->fill([
            'registration_number' => $this->d('registration_number'), 'vehicle_type_id' => $this->d('vehicle_type_id'),
            'body_type_id' => $this->d('body_type_id'), 'body_length_id' => $this->d('body_length_id'),
            'payload_class_id' => $this->d('payload_class_id'), 'permit_type_id' => $this->d('permit_type_id'),
            'payload_tons' => Master::minTons((int) $this->d('payload_class_id')),
            'has_gps' => ['yes' => true, 'no' => false][$this->d('gps')] ?? null,
            'vehicle_status_id' => $vehicle->vehicle_status_id ?? VehicleStatus::Available->value,
            'account_status_id' => AccountStatus::PendingReview->value,
        ])->save();

        $vehicle->setCargo($this->d('cargo', []));

        $owner = ['party_id' => $party->id, 'vehicle_id' => $vehicle->id];
        $this->attach('rc', $owner + ['number' => $this->d('registration_number'), 'valid_upto' => $this->d('rc_valid_upto')]);
        $this->attach('insurance', $owner + ['number' => $this->d('insurance_policy'), 'valid_from' => $this->d('insurance_from'), 'valid_upto' => $this->d('insurance_upto')]);
        $this->attach('puc', $owner + ['number' => $this->d('puc_number'), 'valid_from' => $this->d('puc_from'), 'valid_upto' => $this->d('puc_upto')]);
        $this->attach('fitness', $owner + ['number' => $this->d('fitness_number'), 'valid_upto' => $this->d('fitness_upto')]);
        $this->attach('permit', $owner + ['number' => $this->d('permit_number'), 'valid_upto' => $this->d('permit_upto')]);

        return $party;
    }

    /** A transporter driver is approved by the transporter, so there is no Wheeltrack review queue entry. */
    private function linkedDriver(): ?Party
    {
        $driver = $this->driver(null);
        $organization = $this->form->transporter($this->d('transporter_code'))->organization->id;
        DriverAssociation::request($driver->id, $organization);

        return null;
    }

    private function company(PartyType $type, string $prefix): Party
    {
        $party = $this->party($type, $prefix, $this->d('trade_name') ?: $this->d('legal_name'), $this->form->party());
        $organization = $this->organization($party, [
            'trade_name' => $this->d('trade_name'), 'business_nature_id' => $this->d('business_nature_id'),
            'year_established' => $this->d('year_established'), 'contact_mobile' => $this->d('contact_mobile'),
            'business_email' => $this->d('business_email'), 'website' => $this->d('website'),
            'fleet_size' => $this->d('fleet_size'), 'location_count' => $this->d('location_count'),
        ]);

        $organization->setAddress(1, $this->d('reg_address'), (int) $this->d('reg_city_id'), $this->d('reg_pincode'));
        $this->d('op_same')
            ? $organization->removeAddress(2)
            : $organization->setAddress(2, $this->d('op_address'), (int) $this->d('op_city_id'), $this->d('op_pincode'));

        $this->member($organization, [
            'name' => $this->d('rep_name'), 'designation' => $this->d('rep_designation'), 'employee_type_id' => $this->d('rep_employee_type_id'),
            'employee_code' => $this->d('rep_employee_code'), 'department' => $this->d('rep_department'),
            'joining_date' => $this->d('rep_joining_date'), 'is_signatory' => $this->d('rep_signatory') === 'yes',
        ]);

        $owner = ['party_id' => $party->id];
        foreach ($this->form->sections('co-documents')[0]['fields'] as $field) {
            $this->attach($field['name'], $owner + (($field['expiry'] ?? false) ? ['valid_upto' => $this->d($field['name'].'_expiry')] : []));
        }
        $mine = $owner + ['user_id' => $this->form->user->id];
        $this->attach('identity_proof', $mine + ['number' => $this->d('rep_id_type').' '.Onboarding::mask($this->d('rep_id_number'))]);
        $this->attach('employment_letter', $mine);
        $this->businessNumbers($party);

        return $party;
    }

    private function organization(Party $party, array $values): Organization
    {
        $organization = Organization::firstOrNew(['party_id' => $party->id]);
        $organization->fill($values + [
            'legal_name' => $this->d('legal_name'), 'company_type_id' => $this->d('company_type_id'), 'industry_id' => $this->d('industry_id'),
            'pan' => $this->d('pan'), 'pan_hash' => Onboarding::hash($this->d('pan')),
            'gstin' => $this->d('gstin') ?: null, 'cin' => $this->d('cin') ?: null,
        ])->save();

        return $organization;
    }

    private function member(Organization $organization, array $values): void
    {
        OrganizationMember::updateOrCreate(['organization_id' => $organization->id, 'user_id' => $this->form->user->id], $values + [
            'role_id' => Master::idByCode('roles', 'company_admin'),
            'is_primary' => true, 'account_status_id' => AccountStatus::PendingReview->value,
        ]);
    }

    private function businessNumbers(Party $party): void
    {
        foreach (['pan', 'gstin', 'cin'] as $type) {
            if ($this->d($type)) {
                Verification::queue($type, Onboarding::mask($this->d($type)), ['party_id' => $party->id]);
            }
        }
    }

    private function attach(string $field, array $owner): void
    {
        $this->form->document($field)?->update($owner + ['verification_status_id' => VerificationStatus::UnderReview->value]);
    }

    private function queueForReview(Party $party): void
    {
        ApprovalRequest::submit($party->id, collect($this->form->data())->except(['pan', 'dl_number', 'dl_verified', 'aadhaar_number', 'aadhaar_verified', 'rep_id_number'])->all());
    }
}

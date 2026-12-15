<?php

namespace App\Onboarding;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Enums\PartyType;
use App\Enums\SignupType;
use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\DriverLicence;
use App\Models\OnboardingDraft;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AadhaarLookup;
use Illuminate\Support\Facades\Validator;

/** One account's registration: its saved answers, which steps are done and where it stands. */
final class Onboarding
{
    public readonly SignupType $type;

    public readonly OnboardingDraft $draft;

    public function __construct(public readonly User $user)
    {
        $this->type = SignupType::from($user->signup_type_id);
        $this->draft = OnboardingDraft::firstOrNew(['user_id' => $user->id], ['data' => []]);
    }

    public function data(?string $key = null, mixed $default = null): mixed
    {
        return $key ? data_get($this->draft->data, $key, $default) : $this->draft->data;
    }

    public function put(array $values): void
    {
        $this->draft->data = array_merge($this->draft->data, $values);
        $this->draft->save();
    }

    public function flow(): string
    {
        return Steps::flow($this->type, $this->data());
    }

    /** Step keys with "done", "open" or "locked". A step opens once everything before it is done. */
    public function progress(): array
    {
        $open = true;
        $result = [];

        foreach (Steps::keys($this->flow()) as $key) {
            $done = $open && $this->complete($key);
            $result[$key] = $done ? 'done' : ($open ? 'open' : 'locked');
            $open = $done;
        }

        return $result;
    }

    public function firstIncomplete(): string
    {
        foreach ($this->progress() as $key => $state) {
            if ($state !== 'done') {
                return $key;
            }
        }

        return 'review';
    }

    public function sections(string $step): array
    {
        return Steps::sections($step, $this->data(), $this->user->id, $this->flow());
    }

    /** Field name => validation message, for the answers given (saved ones by default). */
    public function errors(string $step, ?array $input = null, array $uploads = []): array
    {
        $values = $input === null ? $this->data() : array_merge($this->data(), $input);
        $rules = $names = $messages = [];
        $missing = [];

        foreach (Steps::sections($step, $values, $this->user->id, $this->flow()) as $section) {
            foreach ($section['fields'] as $field) {
                $name = $field['name'];

                if (isset($field['show_when']) && data_get($values, $field['show_when'][0]) !== $field['show_when'][1]) {
                    continue;
                }

                if ($field['type'] === 'file') {
                    if ($field['required'] && ! isset($uploads[$name]) && ! $this->data("docs.$name")) {
                        $missing[$name] = "Upload the {$field['label']}.";
                    }
                    if (! isset($uploads[$name]) && $this->document($name)?->verification_status_id === VerificationStatus::Rejected->value) {
                        $missing[$name] = "The earlier {$field['label']} was not accepted. Upload a new one.";
                    }
                    if (($field['expiry'] ?? false) && $this->hasFile($name, $uploads)) {
                        $rules["{$name}_expiry"] = ['required', 'date', 'after_or_equal:today'];
                        $names["{$name}_expiry"] = 'validity date';
                    }

                    continue;
                }

                $rules[$name] = $field['rules'];
                $names[$name] = strtolower($field['label']);

                if (isset($field['each'])) {
                    $rules["$name.*"] = $field['each'];
                }
            }
        }

        $messages = [
            'dob.before_or_equal' => 'You must be at least 18 years old.',
            'regex' => 'Enter a valid :attribute.',
            'referral_code.exists' => 'This referral code does not exist.',
            'city_id.exists' => 'Select a district of the chosen state.',
        ];
        $errors = array_map(fn ($list) => $list[0], Validator::make($values, $rules, $messages, $names)->errors()->toArray());

        return $errors + $missing + $this->extraErrors($step, $values);
    }

    private function hasFile(string $name, array $uploads): bool
    {
        return isset($uploads[$name]) || $this->data("docs.$name");
    }

    /** Checks that need the database: duplicates and matching records. */
    private function extraErrors(string $step, array $values): array
    {
        $errors = [];
        $driverId = Driver::where('user_id', $this->user->id)->value('id');

        if ($step === 'personal-details' && AadhaarLookup::ready() && ($values['aadhaar_verified'] ?? null) !== ($values['aadhaar_number'] ?? null)) {
            $errors['aadhaar_number'] = 'Fetch your details with this Aadhaar number first.';
        }

        if ($step === 'driving-licence' && ! empty($values['dl_number'])
            && DriverLicence::takenByOther(self::hash($values['dl_number']), $driverId ?? 0)) {
            $errors['dl_number'] = 'This driving licence is already registered.';
        }

        if ($step === 'vehicle' && ! empty($values['registration_number'])) {
            $party = Driver::where('user_id', $this->user->id)->value('party_id');

            if (Vehicle::registeredByOther($values['registration_number'], $party ?? 0)) {
                $errors['registration_number'] = 'This vehicle is already registered with another account.';
            }
        }

        if ($step === 'transporter-id' && ! empty($values['transporter_code']) && ! $this->transporter($values['transporter_code'])) {
            $errors['transporter_code'] = 'No approved transporter has this ID.';
        }

        if ($step === 'co-kyc') {
            $own = $this->party()?->organization?->id ?? 0;

            if (! empty($values['pan']) && Organization::usedByOther('pan_hash', self::hash($values['pan']), $own)) {
                $errors['pan'] = 'A company with this PAN is already registered.';
            }
            if (! empty($values['gstin']) && Organization::usedByOther('gstin', $values['gstin'], $own)) {
                $errors['gstin'] = 'A company with this GSTIN is already registered.';
            }
            if (! empty($values['cin']) && Organization::usedByOther('cin', $values['cin'], $own)) {
                $errors['cin'] = 'A company with this number is already registered.';
            }
        }

        return $errors;
    }

    public function complete(string $step): bool
    {
        return match ($step) {
            'identity' => (bool) $this->data('identity_ack'),
            'operating-model' => (bool) $this->data('model'),
            'compliance' => (bool) $this->data('compliance_ack'),
            'transporter-details' => $this->data('confirmed') !== null && $this->data('confirmed') === $this->data('transporter_code'),
            'review' => (bool) $this->draft->submitted_at && ! $this->editable(),
            default => ! $this->errors($step),
        };
    }

    public function transporter(?string $code): ?Party
    {
        return $code ? Party::with('organization')->where('public_code', $code)
            ->where('party_type_id', PartyType::Transporter->value)
            ->where('account_status_id', AccountStatus::Approved->value)->first() : null;
    }

    public function driver(): ?Driver
    {
        return Driver::where('user_id', $this->user->id)->first();
    }

    public function party(): ?Party
    {
        $member = OrganizationMember::with('organization.party')->where('user_id', $this->user->id)->where('is_primary', true)->first();

        return $member?->organization->party ?? $this->driver()?->party;
    }

    /** A transporter driver's request to their transporter. */
    public function association(): ?object
    {
        $driver = $this->driver();

        return $driver ? DriverAssociation::latestFor($driver->id) : null;
    }

    /** Where the submitted registration stands; null before it is submitted. */
    public function status(): ?AccountStatus
    {
        if (! $this->draft->submitted_at) {
            return null;
        }

        if ($party = $this->party()) {
            return AccountStatus::from($party->account_status_id);
        }

        return match (AssociationStatus::tryFrom($this->association()?->association_status_id ?? 0)) {
            AssociationStatus::Approved => AccountStatus::Approved,
            AssociationStatus::Rejected, AssociationStatus::Removed => AccountStatus::Rejected,
            default => AccountStatus::PendingReview,
        };
    }

    /** Answers are locked while under review and after approval. */
    public function editable(): bool
    {
        return in_array($this->status(), [null, AccountStatus::InfoRequired, AccountStatus::Rejected], true);
    }

    public static function hash(string $value): string
    {
        return hash('sha256', strtoupper($value));
    }

    public static function mask(string $value): string
    {
        return str_repeat('X', max(0, strlen($value) - 4)).substr($value, -4);
    }

    /** Labels of uploaded files the reviewer did not accept. */
    public function rejectedFiles(): array
    {
        $labels = [];

        foreach (Steps::keys($this->flow()) as $step) {
            foreach ($this->sections($step) as $section) {
                foreach ($section['fields'] as $field) {
                    if ($field['type'] === 'file' && $this->document($field['name'])?->verification_status_id === VerificationStatus::Rejected->value) {
                        $labels[] = $field['label'];
                    }
                }
            }
        }

        return $labels;
    }

    public function document(string $field): ?Document
    {
        $id = $this->data("docs.$field");

        return $id ? Document::where('uploaded_by_user_id', $this->user->id)->find($id) : null;
    }
}

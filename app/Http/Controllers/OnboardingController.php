<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Models\ApprovalRequest;
use App\Models\City;
use App\Models\Master;
use App\Onboarding\Onboarding;
use App\Onboarding\Steps;
use App\Onboarding\Submission;
use App\Services\AadhaarLookup;
use App\Services\LicenceLookup;
use App\Support\Files;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OnboardingController extends Controller
{
    public function start(Request $request): RedirectResponse
    {
        $form = $this->form($request);

        return redirect('/onboarding/'.($form->editable() && ! $form->draft->submitted_at ? $form->firstIncomplete() : 'status'));
    }

    public function show(Request $request, string $step): Response|RedirectResponse
    {
        $form = $this->form($request);

        if ($step === 'status') {
            return $form->draft->submitted_at ? $this->statusPage($form) : redirect('/onboarding');
        }

        abort_unless(in_array($step, Steps::keys($form->flow()), true), 404);

        if (! $form->editable()) {
            return $step === 'review'
                ? redirect('/onboarding/status')
                : Inertia::render('Onboarding/Readonly', ['summary' => $this->summary($form, $step), 'back' => '/onboarding/status'] + $this->shared($form, $step));
        }

        if ($form->progress()[$step] === 'locked') {
            return redirect('/onboarding/'.$form->firstIncomplete());
        }

        $page = match ($step) {
            'identity' => 'Identity',
            'operating-model' => 'Operate',
            'compliance' => 'Compliance',
            'transporter-details' => 'TransporterDetails',
            'review' => 'Review',
            default => 'Form',
        };

        return Inertia::render("Onboarding/$page", $this->shared($form, $step) + $this->extra($form, $step));
    }

    public function save(Request $request, string $step): RedirectResponse
    {
        $form = $this->form($request);
        abort_unless(in_array($step, Steps::keys($form->flow()), true) && $form->editable() && $form->progress()[$step] !== 'locked', 403);

        match ($step) {
            'identity' => $form->put(['identity_ack' => true]),
            'operating-model' => $form->put(['model' => $request->validate(['model' => ['required', 'in:owner,transporter']], ['model.required' => 'Select how you drive.'])['model']]),
            'compliance' => $form->put(['compliance_ack' => true]),
            'transporter-details' => $this->confirmTransporter($request, $form),
            'review' => $this->submit($request, $form),
            default => $this->saveFields($request, $form, $step),
        };

        if ($step === 'review') {
            return redirect('/onboarding/status');
        }

        if ($step === 'operating-model' && $form->data('model') === 'owner' && $request->boolean('dashboard')) {
            return $this->dashboard($request);
        }

        $keys = Steps::keys($form->flow());

        return redirect('/onboarding/'.$keys[array_search($step, $keys, true) + 1]);
    }

    /** An owner driver can open the dashboard and finish the vehicle steps from there. */
    public function dashboard(Request $request): RedirectResponse
    {
        $form = $this->form($request);
        abort_unless($form->flow() === 'owner' && $form->editable() && $form->progress()['operating-model'] === 'done', 403);

        (new Submission($form))->startDraft();

        return redirect('/app/dashboard');
    }

    /** Only the person who uploaded a registration file can open it here. */
    public function file(Request $request, string $field): StreamedResponse
    {
        $document = $this->form($request)->document($field);
        abort_unless($document, 404);

        return Storage::disk('local')->response($document->storage_key, $document->original_name);
    }

    private function form(Request $request): Onboarding
    {
        abort_unless($request->user()->signup_type_id, 404);

        return new Onboarding($request->user());
    }

    /** Fills the personal details from the Aadhaar number. Only while the admin has the lookup switched on. */
    public function aadhaar(Request $request, AadhaarLookup $lookup): RedirectResponse
    {
        $form = $this->form($request);
        abort_unless(AadhaarLookup::ready() && $form->editable(), 404);

        $number = preg_replace('/\D/', '', (string) $request->input('aadhaar_number'));

        if (! AadhaarLookup::isValidNumber($number)) {
            throw ValidationException::withMessages(['aadhaar_number' => 'Enter a valid 12 digit Aadhaar number.']);
        }

        try {
            $answers = $lookup->fetch($number);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['aadhaar_number' => $e->getMessage()]);
        }

        $form->put($answers + ['aadhaar_number' => $number, 'aadhaar_verified' => $number]);

        return back()->with('status', 'Your details were fetched from Aadhaar.');
    }

    /** Fills the licence details from the licence number and the birth date given earlier. Only while the admin has the lookup switched on. */
    public function licence(Request $request, LicenceLookup $lookup): RedirectResponse
    {
        $form = $this->form($request);
        abort_unless(LicenceLookup::ready() && $form->editable() && $form->progress()['driving-licence'] !== 'locked', 404);

        $number = strtoupper(trim((string) $request->input('dl_number')));

        if (! preg_match('/^[A-Z0-9 \/-]{8,20}$/', $number)) {
            throw ValidationException::withMessages(['dl_number' => 'Enter a valid driving licence number.']);
        }

        if (! $form->data('dob')) {
            throw ValidationException::withMessages(['dl_number' => 'Add your date of birth in Personal Details first.']);
        }

        try {
            $answers = $lookup->fetch($number, $form->data('dob'));
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['dl_number' => $e->getMessage()]);
        }

        $form->put($answers + ['dl_number' => $number, 'dl_verified' => $number]);

        return back()->with('status', 'Your licence details were fetched.');
    }

    private function saveFields(Request $request, Onboarding $form, string $step): void
    {
        $fields = collect($form->sections($step))->flatMap(fn ($section) => $section['fields']);
        $input = [];
        $uploads = [];

        foreach ($fields as $field) {
            $name = $field['name'];

            if ($field['type'] === 'file') {
                if ($request->hasFile($name)) {
                    $rules = ($field['camera'] ?? false) ? ['image', 'mimes:jpg,jpeg,png', 'max:5120'] : Files::RULES;
                    $request->validate([$name => $rules], [], [$name => strtolower($field['label'])]);
                    $uploads[$name] = $request->file($name);
                }
                if ($field['expiry'] ?? false) {
                    $input["{$name}_expiry"] = $request->input("{$name}_expiry");
                }

                continue;
            }

            $value = $request->input($name);
            $input[$name] = match (true) {
                $field['type'] === 'checkbox' => $request->boolean($name),
                $field['type'] === 'checklist' => array_values(array_map('intval', (array) $value)),
                ($field['upper'] ?? false) && is_string($value) => strtoupper(trim($value)),
                default => $value,
            };
        }

        if (isset($input['registration_number'])) {
            $input['registration_number'] = preg_replace('/[\s-]/', '', $input['registration_number']);
        }

        if ($errors = $form->errors($step, $input, $uploads)) {
            throw ValidationException::withMessages($errors);
        }

        $docs = $form->data('docs', []);

        foreach ($fields->where('type', 'file') as $field) {
            $name = $field['name'];

            if (! isset($uploads[$name])) {
                continue;
            }

            $old = $form->document($name);
            $new = Files::store($uploads[$name], $field['document'], $form->user->id);

            if ($old) {
                $new->update(['version' => $old->version + 1]);
                $old->delete();
            }

            $docs[$name] = $new->id;
        }

        // A changed vehicle or transporter has to be confirmed again.
        $reset = match ($step) {
            'vehicle', 'rc', 'insurance', 'puc', 'fitness-permit' => ['compliance_ack' => null],
            default => [],
        };

        $form->put($input + ['docs' => $docs] + $reset);
    }

    private function confirmTransporter(Request $request, Onboarding $form): void
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Confirm the association to continue.']);
        $form->put(['confirmed' => $form->data('transporter_code')]);
    }

    private function submit(Request $request, Onboarding $form): void
    {
        $request->validate(['declaration' => ['accepted']], ['declaration.accepted' => 'Confirm the declaration to submit.']);

        foreach (Steps::keys($form->flow()) as $key) {
            // Checked again in full: things like duplicates or expiry dates can change after a step was saved.
            if ($key !== 'review' && ! $form->complete($key)) {
                throw ValidationException::withMessages(['declaration' => 'Complete "'.Steps::meta($key)['label'].'" first.']);
            }
        }

        $form->put(['declared_at' => date('c')]);
        (new Submission($form))->run();
    }

    /** What every registration screen needs: the sidebar, the heading and the Back link. */
    private function shared(Onboarding $form, string $step): array
    {
        $flow = $form->flow();
        $progress = $step === 'status' || ($form->draft->submitted_at && ! $form->editable()) ? array_fill_keys(Steps::keys($flow), 'done') : $form->progress();
        $done = fn (string $label, string $sub) => ['label' => $label, 'sub' => $sub, 'state' => 'done', 'href' => null];
        $keys = Steps::keys($flow);
        $side = array_map(function (string $key) use ($progress, $form) {
            $meta = Steps::meta($key);
            $state = $progress[$key] ?? 'locked';

            return ['key' => $key, 'label' => $meta['label'], 'sub' => $meta['sub'], 'state' => $state, 'href' => $state !== 'locked' && ($form->editable() || $form->draft->submitted_at) ? "/onboarding/$key" : null];
        }, $keys);
        // Verified while creating the account.
        $account = [$done('Mobile & Email', 'Verify phone & email'), $done('Password', 'Secure your account'), $done('Consent', 'Terms & preferences')];
        $index = array_search($step, $keys, true);

        return [
            'step' => $step,
            'meta' => Steps::meta($step),
            'side' => [
                'steps' => [...$account, ...$side, ...($flow === 'driver' ? [] : [['key' => 'status', 'label' => 'Approval', 'sub' => 'Wheeltrack review', 'state' => $step === 'status' ? 'open' : 'locked', 'href' => null]])],
                'later' => $flow === 'owner' && in_array($step, ['vehicle', 'rc', 'insurance', 'puc', 'fitness-permit', 'compliance'], true),
                'kicker' => ['driver' => 'Driver Onboarding', 'owner' => 'Owner Driver', 'linked' => 'Transporter Driver', 'company' => 'Transporter / Shipper', 'manufacturer' => 'Manufacturer / Supplier'][$flow],
                'heading' => ['driver' => ["Let's get you", 'road-ready.'], 'owner' => ['Get your vehicle', 'road-ready.'], 'linked' => ['Link your', 'transporter.'], 'company' => ['Register your', 'company.'], 'manufacturer' => ['Register your', 'company.']][$flow],
            ],
            'back' => $step === 'status' || $index === 0 ? null : '/onboarding/'.$keys[$index - 1],
        ];
    }

    private function extra(Onboarding $form, string $step): array
    {
        return match ($step) {
            'operating-model' => ['model' => $form->data('model')],
            'compliance' => ['checks' => array_map(fn ($check) => [$check[0], $form->complete($check[1])], [['RC Verification', 'rc'], ['Insurance Verification', 'insurance'], ['PUC Verification', 'puc'], ['Fitness / Permit', 'fitness-permit']])],
            'transporter-details' => ['transporter' => $this->transporterCard($form), 'driver' => ['name' => trim($form->data('first_name').' '.$form->data('last_name')), 'mobile' => $form->user->mobile, 'licence' => Onboarding::mask($form->data('dl_number', ''))], 'confirmed' => $form->complete('transporter-details')],
            'review' => ['summary' => $this->summary($form), 'transporter' => $form->flow() === 'linked' ? $this->transporterCard($form) : null],
            default => $this->formProps($form, $step),
        };
    }

    private function formProps(Onboarding $form, string $step): array
    {
        $values = $files = [];
        $needsCities = false;
        $sections = array_map(function (array $section) use ($form, &$values, &$files, &$needsCities) {
            $section['fields'] = array_map(function (array $field) use ($form, &$values, &$files, &$needsCities) {
                $name = $field['name'];
                $needsCities = $needsCities || $field['type'] === 'city';

                if ($field['type'] === 'file') {
                    $document = $form->document($name);
                    $files[$name] = $document ? ['name' => $document->original_name, 'size' => $document->size_bytes, 'url' => "/onboarding/file/$name", 'image' => str_starts_with($document->mime_type, 'image/')] : null;
                    if ($field['expiry'] ?? false) {
                        $values["{$name}_expiry"] = $form->data("{$name}_expiry", '');
                    }
                } else {
                    $empty = ['checkbox' => false, 'checklist' => []][$field['type']] ?? '';
                    $values[$name] = $form->data($name) ?? $this->prefill($form, $name) ?? $empty;
                }

                $field['required'] = $field['required'] ?? in_array('required', $field['rules'], true);
                unset($field['rules'], $field['each'], $field['document']);

                return $field;
            }, $section['fields']);

            return $section;
        }, $form->sections($step));

        return [
            'sections' => $sections,
            'values' => (object) $values,
            'files' => (object) $files,
            'states' => Master::options('states'),
            'cities' => $needsCities ? City::forDropdown() : [],
        ];
    }

    private function prefill(Onboarding $form, string $name): mixed
    {
        return match ($name) {
            'id_proof' => 'Aadhaar Card',
            'permanent_same', 'op_same' => true,
            'contact_mobile' => $form->user->mobile,
            'business_email' => $form->user->email,
            default => null,
        };
    }

    private function transporterCard(Onboarding $form): ?array
    {
        $party = $form->transporter($form->data('transporter_code'));

        if (! $party) {
            return null;
        }

        $organization = $party->organization;
        $city = $organization->addresses()->firstWhere('address_type_id', 1);

        return [
            'name' => $party->display_name, 'code' => $party->public_code, 'contact' => $organization->contact_mobile, 'email' => $organization->business_email,
            'base' => $city ? "{$city->city}, {$city->state}" : '—', 'fleet' => $organization->fleet_size, 'since' => date('M Y', strtotime($party->created_at)),
        ];
    }

    /** Saved answers as label/value rows, one block per step, for the review screen. */
    private function summary(Onboarding $form, ?string $only = null): array
    {
        $blocks = [];
        $progress = $form->progress();

        foreach (Steps::keys($form->flow()) as $key) {
            if ($key === 'review' || ($only !== null && $key !== $only)) {
                continue;
            }

            $rows = [];

            foreach ($form->sections($key) as $section) {
                foreach ($section['fields'] as $field) {
                    $value = $field['type'] === 'file' ? $form->document($field['name'])?->original_name : $form->data($field['name']);

                    if ($value === null || $value === '' || $value === [] || $value === false) {
                        continue;
                    }

                    $names = fn ($options) => collect($options)->mapWithKeys(fn ($o) => [data_get($o, 'id') => data_get($o, 'name')]);
                    $rows[] = [$field['label'], match ($field['type']) {
                        'select', 'pills' => $names($field['options'])[$value] ?? $value,
                        'checklist' => collect($value)->map(fn ($v) => $names($field['options'])[$v] ?? $v)->join(', '),
                        'state' => Master::name('states', (int) $value),
                        'city' => Master::name('cities', (int) $value),
                        'checkbox' => 'Yes',
                        'lookup' => Onboarding::mask((string) $value),
                        'date' => date('d M Y', strtotime($value)),
                        default => (string) $value,
                    }, $field['type'] === 'file' ? '/onboarding/file/'.$field['name'] : null];
                }
            }

            $blocks[] = ['label' => Steps::meta($key)['label'], 'href' => "/onboarding/$key", 'done' => $progress[$key] === 'done', 'rows' => $rows];
        }

        return $blocks;
    }

    private function statusPage(Onboarding $form): Response
    {
        $status = $form->status();
        $party = $form->party();
        $linked = $form->flow() === 'linked';
        $association = $linked ? $form->association() : null;
        $request = $party ? ApprovalRequest::latestFor($party->id) : null;
        $label = $status->name === 'PendingReview' ? ($linked ? 'Pending Transporter Approval' : 'Under Wheeltrack Review') : Master::name('account_statuses', $status->value);

        return Inertia::render('Onboarding/Status', $this->shared($form, 'status') + [
            'state' => match ($status) {
                AccountStatus::Approved => 'approved',
                AccountStatus::Rejected, AccountStatus::InfoRequired, AccountStatus::Suspended => 'action',
                default => 'pending',
            },
            'label' => $label,
            'editable' => $form->editable(),
            'rejected' => $form->rejectedFiles(),
            'remarks' => $linked ? ($association && $association->association_status_id !== AssociationStatus::Approved->value ? $association->reason : null) : $request?->remarks,
            'record' => array_values(array_filter([
                $party ? ['Wheeltrack ID', $party->public_code] : ['Driver ID', $form->driver()?->public_code],
                ['Name', $party?->display_name ?? $form->driver()?->fullName()],
                $linked ? ['Transporter ID', $form->data('transporter_code')] : null,
                ['Submitted On', date('d M Y', strtotime($form->draft->submitted_at))],
            ])),
            'workspace' => in_array($status, [AccountStatus::Approved, AccountStatus::PendingReview], true) && $party !== null,
        ]);
    }
}

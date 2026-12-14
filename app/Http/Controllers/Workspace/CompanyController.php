<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Enums\OtpPurpose;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Master;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\Verification;
use App\Services\Otp\OtpService;
use App\Support\Files;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** The company's own records: profile, representatives, vehicle assignment, documents and history. */
class CompanyController extends Controller
{
    /** Screens a representative can be given. */
    private const MODULES = ['overview', 'profile', 'vehicles', 'drivers', 'assignments', 'documents', 'audit', 'loads', 'bids', 'trips', 'payments', 'messages'];

    private const COMPANY_ROLES = ['authorized_representative', 'operations_manager', 'fleet_manager', 'driver_association_manager', 'document_compliance_manager', 'finance_manager', 'viewer'];

    public function profile(Workspace $ws): Response
    {
        $organization = $this->organization($ws);
        $vehicles = Vehicle::where('owner_party_id', $ws->party->id)->get();

        return Inertia::render('Workspace/Company/Profile', [
            'company' => [
                'legalName' => $organization->legal_name, 'tradeName' => $organization->trade_name,
                'type' => Master::name('company_types', $organization->company_type_id), 'nature' => Master::name('business_natures', $organization->business_nature_id),
                'industry' => Master::name('industries', $organization->industry_id), 'year' => $organization->year_established,
                'contact' => $organization->contact_mobile, 'email' => $organization->business_email, 'website' => $organization->website,
                'fleet' => $organization->fleet_size, 'locations' => $organization->location_count,
                'addresses' => $organization->addresses()->map(fn ($a) => [
                    'label' => Master::name('address_types', $a->address_type_id).' address', 'text' => "{$a->line}, {$a->city}, {$a->state} {$a->pincode}",
                ]),
            ],
            'kyc' => Verification::ofParty($ws->party->id)->map(fn ($v) => [
                'name' => $v->name, 'number' => $v->masked_number, 'status' => Master::name('verification_statuses', $v->verification_status_id),
                'verified' => $v->verification_status_id === VerificationStatus::Verified->value,
            ]),
            'counts' => [
                'representatives' => OrganizationMember::where('organization_id', $organization->id)->whereNull('deactivated_at')->count(),
                'vehicles' => $vehicles->where('account_status_id', AccountStatus::Approved->value)->count().' / '.$vehicles->count(),
                'drivers' => DriverAssociation::ofOrganization($organization->id, AssociationStatus::Approved)->count(),
                'requests' => DriverAssociation::ofOrganization($organization->id, AssociationStatus::Pending)->count(),
            ],
            'canEdit' => $this->isAdmin($ws),
        ]);
    }

    public function updateProfile(Request $request, Workspace $ws): RedirectResponse
    {
        abort_unless($this->isAdmin($ws), 403);
        // Legal name, type, addresses and business numbers change only through a Wheeltrack review.
        $data = $request->validate([
            'contact_mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'fleet_size' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'location_count' => ['nullable', 'integer', 'min:0', 'max:999999'],
        ], ['contact_mobile.regex' => 'Enter a valid 10 digit mobile number.']);
        $this->organization($ws)->update($data);

        return back()->with('status', 'Company profile saved.');
    }

    public function representatives(Workspace $ws): Response
    {
        $organization = $this->organization($ws);
        $members = OrganizationMember::with('user')->where('organization_id', $organization->id)->orderByDesc('is_primary')->orderBy('id')->get();

        return Inertia::render('Workspace/Company/Representatives', [
            'representatives' => $members->map(fn (OrganizationMember $m) => [
                'id' => $m->id, 'name' => $m->name ?: $ws->party->display_name, 'designation' => $m->designation,
                'mobile' => $m->user->mobile, 'email' => $m->user->email,
                'roleId' => $m->role_id, 'role' => Master::name('roles', $m->role_id), 'primary' => (bool) $m->is_primary,
                'signatory' => (bool) $m->is_signatory, 'active' => ! $m->deactivated_at,
                'permissions' => $m->permissionCodes(), 'custom' => $m->hasOwnPermissions(),
                'activity' => AuditLog::ofParty($ws->party->id, userId: $m->user_id)->take(20)->map(fn (AuditLog $l) => ['at' => date('d M Y, g:i A', strtotime($l->created_at)), 'action' => $l->action])->values(),
            ]),
            'roles' => collect(Master::options('roles'))->filter(fn ($r) => in_array(Master::code('roles', $r->id), self::COMPANY_ROLES, true))->values(),
            'employeeTypes' => Master::options('employee_types'),
            'modules' => collect(self::MODULES)->map(fn ($code) => ['code' => $code, 'name' => Master::name('permissions', Master::idByCode('permissions', $code))]),
            'canEdit' => $this->isAdmin($ws),
        ]);
    }

    /** Both codes go to the new person: entering them is their consent to represent the company. */
    public function representativeOtp(Request $request, Workspace $ws, OtpService $otp): RedirectResponse
    {
        abort_unless($this->isAdmin($ws), 403);
        $data = $this->contact($request);
        $otp->send($data['mobile'], OtpPurpose::Register);
        $otp->send($data['email'], OtpPurpose::Register);

        return back()->with('status', 'OTP sent to the representative\'s mobile and email.');
    }

    public function addRepresentative(Request $request, Workspace $ws, OtpService $otp): RedirectResponse
    {
        abort_unless($this->isAdmin($ws), 403);
        $organization = $this->organization($ws);
        $contact = $this->contact($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'designation' => ['required', 'string', 'max:120'],
            'employee_type_id' => ['required', Rule::exists('employee_types', 'id')],
            'employee_code' => ['nullable', 'string', 'max:60'],
            'department' => ['nullable', 'string', 'max:120'],
            'joining_date' => ['nullable', 'date', 'before_or_equal:today'],
            'is_signatory' => ['required', 'boolean'],
            'role_id' => $this->roleRule(),
            'mobile_otp' => ['required', 'digits_between:4,6'],
            'email_otp' => ['required', 'digits:6'],
        ]);

        $user = User::where('mobile', $contact['mobile'])->orWhere('email', $contact['email'])->first();
        // An existing login can join only if it is the same person and belongs to no driver or company yet.
        if ($user && ($user->mobile !== $contact['mobile'] || $user->email !== $contact['email']
            || Driver::where('user_id', $user->id)->exists() || OrganizationMember::where('user_id', $user->id)->exists())) {
            throw ValidationException::withMessages(['mobile' => 'This mobile number or email is already used by another account.']);
        }

        foreach (['mobile', 'email'] as $channel) {
            if (! $otp->verify($contact[$channel], OtpPurpose::Register, $data["{$channel}_otp"])) {
                throw ValidationException::withMessages(["{$channel}_otp" => 'Incorrect or expired OTP.']);
            }
        }

        DB::transaction(function () use ($user, $contact, $data, $organization, $ws) {
            if (! $user) {
                // No password is set for them; they sign in by OTP or choose one with "forgot password".
                $user = User::create($contact + ['password' => Str::password(32), 'language_id' => $ws->user->language_id, 'signup_type_id' => $ws->user->signup_type_id]);
                $user->forceFill(['mobile_verified_at' => date('Y-m-d H:i:s'), 'email_verified_at' => date('Y-m-d H:i:s')])->save();
            }

            OrganizationMember::create(collect($data)->except(['mobile_otp', 'email_otp'])->all() + [
                'organization_id' => $organization->id, 'user_id' => $user->id, 'account_status_id' => AccountStatus::Approved->value,
            ]);
        });

        return back()->with('status', "{$data['name']} added as representative.");
    }

    /** Change the role or the screens of a representative. The primary one always keeps everything. */
    public function updateRepresentative(Request $request, Workspace $ws, OrganizationMember $member): RedirectResponse
    {
        $this->editable($ws, $member);
        $data = $request->validate([
            'role_id' => $this->roleRule(),
            'permissions' => ['nullable', 'array'], 'permissions.*' => [Rule::in(self::MODULES)],
        ]);
        $member->update(['role_id' => $data['role_id']]);
        $member->setPermissions($data['permissions'] ?? []);

        return back()->with('status', 'Representative updated.');
    }

    public function toggleRepresentative(Workspace $ws, OrganizationMember $member): RedirectResponse
    {
        $this->editable($ws, $member);
        $member->update(['deactivated_at' => $member->deactivated_at ? null : date('Y-m-d H:i:s')]);

        return back()->with('status', $member->deactivated_at ? 'Representative deactivated.' : 'Representative reactivated.');
    }

    public function assignments(Workspace $ws): Response
    {
        $organization = $this->organization($ws);
        $drivers = Driver::whereIn('id', DriverAssociation::approvedDriverIds($organization->id))->orderBy('first_name')->get();
        $history = VehicleAssignment::historyOf($ws->party->id);
        $current = $history->whereNull('removed_at')->keyBy('driver_id');

        return Inertia::render('Workspace/Company/Assignments', [
            'drivers' => $drivers->map(fn (Driver $d) => ['id' => $d->id, 'name' => $d->fullName(), 'code' => $d->public_code, 'vehicle' => $current->get($d->id)?->registration_number]),
            'vehicles' => Vehicle::where('owner_party_id', $ws->party->id)->where('account_status_id', AccountStatus::Approved->value)
                ->orderBy('registration_number')->get()->map(fn (Vehicle $v) => ['id' => $v->id, 'no' => $v->registration_number]),
            'history' => $history->map(fn ($h) => [
                'id' => $h->id, 'vehicle' => $h->registration_number, 'driver' => "{$h->first_name} {$h->last_name}",
                'assigned' => date('d M Y, g:i A', strtotime($h->assigned_at)),
                'removed' => $h->removed_at ? date('d M Y, g:i A', strtotime($h->removed_at)) : null,
                'by' => User::displayName($h->assigned_by_user_id),
            ]),
        ]);
    }

    public function assign(Request $request, Workspace $ws): RedirectResponse
    {
        $organization = $this->organization($ws);
        $data = $request->validate([
            'driver_id' => ['required', 'integer'],
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where('owner_party_id', $ws->party->id)->where('account_status_id', AccountStatus::Approved->value)],
        ]);
        abort_unless(Driver::whereKey($data['driver_id'])->whereIn('id', DriverAssociation::approvedDriverIds($organization->id))->exists(), 403);

        DB::transaction(fn () => empty($data['vehicle_id'])
            ? VehicleAssignment::release((int) $data['driver_id'], $ws->party->id)
            : VehicleAssignment::assign((int) $data['vehicle_id'], (int) $data['driver_id'], $ws->user->id));

        return back()->with('status', empty($data['vehicle_id']) ? 'Vehicle removed from the driver.' : 'Vehicle assigned.');
    }

    public function documents(Workspace $ws): Response
    {
        $this->organization($ws);
        $all = Document::ofCompany($ws->party->id);
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));
        $row = fn ($d) => [
            'id' => $d->id, 'owner' => $d->registration_number ?? 'Company', 'typeId' => $d->document_type_id, 'vehicleId' => $d->vehicle_id,
            'name' => $d->name, 'file' => $d->original_name, 'version' => $d->version, 'validUpto' => $d->valid_upto,
            'status' => Master::name('verification_statuses', $d->verification_status_id), 'statusId' => $d->verification_status_id,
            'reason' => $d->rejection_reason, 'uploaded' => date('d M Y', strtotime($d->created_at)),
            'expiry' => ! $d->valid_upto ? null : ($d->valid_upto < $today ? 'expired' : ($d->valid_upto <= $soon ? 'expiring' : 'valid')),
        ];
        $current = $all->whereNull('deleted_at')->map($row)->values();
        $have = $current->where('owner', 'Company')->pluck('typeId');

        return Inertia::render('Workspace/Company/Documents', [
            'documents' => $current,
            'renewals' => $all->whereNotNull('deleted_at')->map($row)->values(),
            'companyTypes' => Document::types('company'),
            'vehicleTypes' => Document::types('vehicle'),
            'vehicles' => Vehicle::where('owner_party_id', $ws->party->id)->orderBy('registration_number')->get()->map(fn (Vehicle $v) => ['id' => $v->id, 'no' => $v->registration_number]),
            'missing' => Document::types('company')->filter(fn ($t) => $t->is_mandatory && ! $have->contains($t->id))->pluck('name')->values(),
        ]);
    }

    /** A new or renewed paper. It waits for review like the first one. */
    public function uploadDocument(Request $request, Workspace $ws): RedirectResponse
    {
        $this->organization($ws);
        $data = $request->validate([
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where('owner_party_id', $ws->party->id)],
            'type_id' => ['required', Rule::exists('document_types', 'id')->where('applies_to', $request->input('vehicle_id') ? 'vehicle' : 'company')],
            'valid_upto' => ['nullable', 'date', 'after_or_equal:today'],
            'file' => ['required', ...Files::RULES],
        ]);
        $vehicleId = empty($data['vehicle_id']) ? null : (int) $data['vehicle_id'];

        DB::transaction(function () use ($data, $request, $ws, $vehicleId) {
            $version = Document::replace($ws->party->id, (int) $data['type_id'], $vehicleId);
            Files::store($request->file('file'), Master::code('document_types', (int) $data['type_id']), $ws->user->id, [
                'party_id' => $ws->party->id, 'vehicle_id' => $vehicleId, 'version' => $version,
                'valid_upto' => $data['valid_upto'] ?? null,
            ]);
        });

        return back()->with('status', 'Document uploaded. Wheeltrack will review it.');
    }

    public function audit(Request $request, Workspace $ws): Response
    {
        $this->organization($ws);
        $type = in_array($request->query('type'), ['organizations', 'organization_members', 'documents', 'vehicles', 'driver_associations', 'loads', 'trips'], true) ? $request->query('type') : null;

        return Inertia::render('Workspace/Company/Audit', [
            'type' => $type ?? '',
            'entries' => AuditLog::ofParty($ws->party->id, $type)->map(fn (AuditLog $l) => [
                'id' => $l->id, 'at' => date('d M Y, g:i A', strtotime($l->created_at)), 'action' => $l->action,
                'user' => $l->user_id ? User::displayName($l->user_id) : 'Wheeltrack',
            ]),
        ]);
    }

    /** These screens belong to companies; an owner driver has none. */
    private function organization(Workspace $ws): Organization
    {
        return $ws->party->organization ?? abort(403);
    }

    private function isAdmin(Workspace $ws): bool
    {
        return $ws->can('representatives');
    }

    private function editable(Workspace $ws, OrganizationMember $member): void
    {
        abort_unless($this->isAdmin($ws) && $member->organization_id === $this->organization($ws)->id && ! $member->is_primary && $member->user_id !== $ws->user->id, 403);
    }

    private function roleRule(): array
    {
        return ['required', Rule::exists('roles', 'id')->where(fn ($q) => $q->whereIn('code', self::COMPANY_ROLES))];
    }

    private function contact(Request $request): array
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);

        return $request->validate([
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['required', 'email', 'max:255'],
        ], ['mobile.regex' => 'Enter a valid 10 digit mobile number.']);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\ApprovalRequest;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Master;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Verification;
use App\Services\AccountReview;
use App\Support\AdminKyc;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends Controller
{
    private const DECISIONS = ['approve' => AccountStatus::Approved, 'info' => AccountStatus::InfoRequired, 'reject' => AccountStatus::Rejected, 'suspend' => AccountStatus::Suspended, 'restore' => AccountStatus::Approved];

    public function accounts(Request $request): Response
    {
        $status = (int) $request->query('status', AccountStatus::PendingReview->value);
        $search = trim((string) $request->query('q'));
        $type = (int) $request->query('type');
        $perPage = $this->perPage($request);
        $list = Party::reviewList($status, $search, $status === AccountStatus::PendingReview->value, $request->boolean('new') ? date('Y-m-01 00:00:00') : null, $type, $perPage);

        $list->through(fn ($p) => [
            'id' => $p->id, 'code' => $p->public_code, 'name' => $p->display_name,
            'type' => Master::name('party_types', $p->party_type_id), 'status' => Master::name('account_statuses', $p->account_status_id), 'statusId' => $p->account_status_id, 'updated' => $this->day($p->updated_at, true),
        ]);
        $counts = Party::countsByStatus();

        return Inertia::render('Admin/Accounts', [
            'list' => $list,
            'status' => $status,
            'search' => $search,
            'type' => $type,
            'perPage' => $perPage,
            'types' => collect(Master::options('party_types')),
            'tabs' => collect(AccountStatus::cases())->reject(fn ($s) => $s === AccountStatus::Draft)
                ->map(fn ($s) => [$s->value, Master::name('account_statuses', $s->value), $counts[$s->value] ?? 0])->values()
                ->prepend([0, 'All', $counts->except(AccountStatus::Draft->value)->sum()]),
            'vehicleCount' => Vehicle::pendingApproval()->count(),
        ]);
    }

    public function account(Request $request, Party $party): Response
    {
        $admin = $request->user('admin');
        // This screen shows PAN and licence numbers in full, so opening it is recorded.
        Audit::admin($admin, 'account.viewed', 'parties', $party->id, $party->id);

        $status = AccountStatus::from($party->account_status_id);
        $organization = $party->organization;
        $driver = $party->driver;
        $userIds = $driver ? [$driver->user_id] : OrganizationMember::where('organization_id', $organization?->id)->pluck('user_id')->all();
        $decisions = array_keys(array_filter(self::DECISIONS, fn ($to, $key) => in_array($to, AccountReview::allowed($status), true)
            && ($key === 'restore') === ($status === AccountStatus::Suspended && $to === AccountStatus::Approved)
            && (! in_array($key, ['suspend', 'restore'], true) || $admin->isPlatformAdmin()), ARRAY_FILTER_USE_BOTH));

        return Inertia::render('Admin/Account', [
            'party' => ['id' => $party->id, 'name' => $party->display_name, 'code' => $party->public_code, 'type' => Master::name('party_types', $party->party_type_id), 'status' => Master::name('account_statuses', $status->value)],
            'blocks' => array_values(array_filter([
                $this->loginBlock($userIds),
                $organization ? $this->companyBlock($organization) : null,
                $organization ? $this->memberBlock($organization->id) : null,
                $driver ? AdminKyc::driverBlock($driver) : null,
                ...Vehicle::where('owner_party_id', $party->id)->get()->map(fn (Vehicle $v) => $this->vehicleBlock($v))->all(),
            ])),
            'documents' => AdminKyc::documents(Document::forReview('party_id', $party->id)),
            'checks' => AdminKyc::checks(Verification::forReview($party->id, $userIds)),
            'history' => ApprovalRequest::historyOf($party->id)
                ->map(fn ($h) => ['id' => $h->id, 'status' => Master::name('account_statuses', $h->to_status_id), 'remarks' => $h->remarks, 'by' => $h->name, 'at' => $this->day($h->created_at, true), 'version' => $h->version]),
            'decisions' => $decisions,
        ]);
    }

    public function decide(Request $request, Party $party): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $request->validate([
            'decision' => ['required', 'in:'.implode(',', array_keys(self::DECISIONS))],
            'remarks' => ['nullable', 'required_unless:decision,approve,restore', 'string', 'max:1000'],
            'documents' => ['array'], 'documents.*' => ['integer'],
        ], ['remarks.required_unless' => 'Write the reason. The applicant sees it.']);
        abort_if(in_array($data['decision'], ['suspend', 'restore'], true) && ! $admin->isPlatformAdmin(), 403);
        // "Approve" must not quietly lift a suspension, or the other way round.
        abort_if(($data['decision'] === 'restore') !== ($party->account_status_id === AccountStatus::Suspended->value), 422);

        $rejected = in_array($data['decision'], ['info', 'reject'], true) ? $data['documents'] ?? [] : [];
        AccountReview::decide($party, self::DECISIONS[$data['decision']], $data['remarks'] ?? null, $admin->id, $rejected);
        Audit::admin($admin, "account.{$data['decision']}", 'parties', $party->id, $party->id, array_filter(['remarks' => $data['remarks'] ?? null, 'rejected_documents' => $rejected]));

        return back()->with('status', 'Saved.');
    }

    public function vehicles(): Response
    {
        return Inertia::render('Admin/Vehicles', [
            'vehicles' => Vehicle::pendingApproval()->oldest()->get()->map(function (Vehicle $v) {
                $party = Party::find($v->owner_party_id);

                return $this->vehicleBlock($v) + [
                    'id' => $v->id, 'owner' => $party->display_name, 'partyId' => $party->id,
                    'documents' => AdminKyc::documents(Document::forReview('vehicle_id', $v->id)),
                ];
            }),
        ]);
    }

    public function decideVehicle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $request->validate([
            'approve' => ['required', 'boolean'],
            'remarks' => ['nullable', 'required_if_declined:approve', 'string', 'max:1000'],
        ], ['remarks.required_if_declined' => 'Write the reason for rejecting.']);
        abort_unless(Vehicle::pendingApproval()->whereKey($vehicle->id)->exists(), 422);

        AccountReview::decideVehicle($vehicle, (bool) $data['approve'], $data['remarks'] ?? null, $admin->id);
        Audit::admin($admin, $data['approve'] ? 'vehicle.approve' : 'vehicle.reject', 'vehicles', $vehicle->id, $vehicle->owner_party_id, array_filter(['remarks' => $data['remarks'] ?? null]));

        return back()->with('status', "{$vehicle->registration_number} saved.");
    }

    public function audit(Request $request): Response
    {
        $search = trim((string) $request->query('q'));
        $table = (string) $request->query('table');
        $adminId = (int) $request->query('admin');
        $perPage = $this->perPage($request);
        $list = AuditLog::listing($search, $table, $adminId, $perPage);
        $list->through(fn ($l) => ['id' => $l->id, 'at' => $this->day($l->created_at, true), 'by' => $l->name, 'action' => $l->action, 'subject' => "{$l->subject_table} #{$l->subject_id}", 'party' => $l->display_name, 'ip' => $l->ip_address]);

        return Inertia::render('Admin/Audit', [
            'list' => $list, 'search' => $search, 'table' => $table, 'admin' => $adminId, 'perPage' => $perPage,
            'tables' => AuditLog::tables(), 'admins' => Admin::orderBy('name')->get(['id', 'name']),
            'vehicleCount' => Vehicle::pendingApproval()->count(),
        ]);
    }

    private function day(?string $value, bool $time = false): ?string
    {
        return $value ? date($time ? 'd M Y, H:i' : 'd M Y', strtotime($value)) : null;
    }

    private function block(string $title, array $rows): array
    {
        return ['title' => $title, 'rows' => array_values(array_filter($rows, fn ($row) => $row[1] !== null && $row[1] !== ''))];
    }

    private function loginBlock(array $userIds): array
    {
        return $this->block('Login accounts', User::whereIn('id', $userIds)->get(['mobile', 'email'])
            ->flatMap(fn ($u) => [['Mobile (verified by OTP)', $u->mobile], ['Email (verified by OTP)', $u->email]])->all());
    }

    private function companyBlock($o): array
    {
        $rows = [
            ['Legal name', $o->legal_name], ['Trade name', $o->trade_name],
            ['Company type', Master::name('company_types', $o->company_type_id)], ['Nature', Master::name('business_natures', $o->business_nature_id)],
            ['Industry', Master::name('industries', $o->industry_id)], ['Established', $o->year_established],
            ['PAN', $o->pan], ['GSTIN', $o->gstin], ['CIN / LLPIN', $o->cin],
            ['Contact', $o->contact_mobile], ['Business email', $o->business_email], ['Website', $o->website],
            ['Fleet size', $o->fleet_size], ['Locations', $o->location_count],
        ];

        foreach ($o->addresses() as $address) {
            $rows[] = [Master::name('address_types', $address->address_type_id).' address', "{$address->line}, {$address->city}, {$address->state} {$address->pincode}"];
        }

        return $this->block('Company', $rows);
    }

    private function memberBlock(int $organizationId): ?array
    {
        $m = OrganizationMember::where('organization_id', $organizationId)->where('is_primary', true)->first();

        return $m ? $this->block('Primary representative', [
            ['Designation', $m->designation], ['Employee type', Master::name('employee_types', $m->employee_type_id)],
            ['Employee code', $m->employee_code], ['Department', $m->department], ['Joining date', $this->day($m->joining_date)],
            ['Authorized signatory', $m->is_signatory ? 'Yes' : 'No'],
        ]) : null;
    }

    private function vehicleBlock(Vehicle $v): array
    {
        return $this->block("Vehicle {$v->registration_number}", [
            ['Type', Master::name('vehicle_types', $v->vehicle_type_id)], ['Body', Master::name('body_types', $v->body_type_id)],
            ['Length', Master::name('body_lengths', $v->body_length_id)], ['Payload', Master::name('payload_classes', $v->payload_class_id)],
            ['Permit', Master::name('permit_types', $v->permit_type_id)], ['GPS', $v->has_gps === null ? null : ($v->has_gps ? 'Yes' : 'No')],
            ['Can carry', $v->cargoNames()],
            ['Approval', Master::name('account_statuses', $v->account_status_id)],
        ]);
    }
}

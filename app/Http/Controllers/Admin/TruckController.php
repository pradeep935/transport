<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\Vehicle;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** All trucks. New ones are approved on the Vehicles screen. */
class TruckController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = ['work' => (int) $request->query('work'), 'approval' => (int) $request->query('approval'), 'q' => trim((string) $request->query('q')), 'type' => (int) $request->query('type')];
        $list = Vehicle::adminList($filters['work'], $filters['approval'], $filters['q'], $filters['type'], $this->perPage($request));

        $list->through(fn (Vehicle $v) => [
            'id' => $v->id, 'number' => $v->registration_number, 'partyId' => $v->owner_party_id, 'owner' => $v->owner?->display_name,
            'type' => Master::name('vehicle_types', $v->vehicle_type_id), 'work' => Master::name('vehicle_statuses', $v->vehicle_status_id),
            'approvalId' => $v->account_status_id, 'approval' => Master::name('account_statuses', $v->account_status_id),
        ]);
        $counts = Vehicle::countsByWorkStatus();

        return Inertia::render('Admin/Trucks', [
            'list' => $list,
            'filters' => $filters,
            'perPage' => $this->perPage($request),
            'truckTypes' => Master::options('vehicle_types'),
            'approvals' => collect(AccountStatus::cases())->reject(fn ($s) => $s === AccountStatus::Draft)->map(fn ($s) => [$s->value, Master::name('account_statuses', $s->value)])->values(),
            'tabs' => collect(VehicleStatus::cases())->map(fn ($s) => [$s->value, Master::name('vehicle_statuses', $s->value), $counts[$s->value] ?? 0])
                ->prepend([0, 'All', $counts->sum()]),
            'waiting' => Vehicle::pendingApproval()->count(),
            'canSuspend' => $request->user('admin')->isPlatformAdmin(),
        ]);
    }

    /** A suspended truck cannot be put on a new trip; restoring it makes it approved again. */
    public function toggle(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin->isPlatformAdmin(), 403);
        $suspended = $vehicle->account_status_id === AccountStatus::Suspended->value;
        abort_unless($suspended || $vehicle->account_status_id === AccountStatus::Approved->value, 422, 'Only an approved truck can be suspended.');

        $vehicle->update(['account_status_id' => ($suspended ? AccountStatus::Approved : AccountStatus::Suspended)->value]);
        Audit::admin($admin, $suspended ? 'vehicle.restored' : 'vehicle.suspended', 'vehicles', $vehicle->id, $vehicle->owner_party_id);

        return back()->with('status', "{$vehicle->registration_number} ".($suspended ? 'restored.' : 'suspended.'));
    }
}

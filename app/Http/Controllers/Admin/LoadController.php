<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LoadStatus;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Load;
use App\Models\Master;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoadController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'status' => (int) $request->query('status'),
            'q' => trim((string) $request->query('q')),
            'month' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month')) ? $request->query('month') : null,
            'bids' => $request->query('bids') === 'pending',
            'truckType' => (int) $request->query('truck_type'),
        ];
        $list = Load::adminList($filters['status'], $filters['q'], $filters['month'], $filters['bids'], $filters['truckType'], $this->perPage($request));
        $cities = City::namesOf($list->pluck('pickup_city_id')->merge($list->pluck('drop_city_id')));

        $list->through(fn (Load $l) => [
            'id' => $l->id, 'code' => $l->load_code, 'by' => $l->poster?->display_name,
            'route' => ($cities[$l->pickup_city_id] ?? '').' → '.($cities[$l->drop_city_id] ?? ''),
            'amount' => (float) $l->offered_amount, 'bids' => $l->bids_count, 'statusId' => $l->load_status_id,
            'status' => Master::name('load_statuses', $l->load_status_id), 'date' => date('d M Y', strtotime($l->created_at)),
        ]);
        $counts = Load::countsByStatus();

        return Inertia::render('Admin/Loads', [
            'list' => $list,
            'filters' => $filters,
            'perPage' => $this->perPage($request),
            'truckTypes' => Master::options('vehicle_types'),
            'tabs' => collect(LoadStatus::cases())->map(fn ($s) => [$s->value, Master::name('load_statuses', $s->value), $counts[$s->value] ?? 0])
                ->prepend([0, 'All', $counts->sum()]),
        ]);
    }

    public function show(Request $request, Load $load): Response
    {
        $cities = City::namesOf([$load->pickup_city_id, $load->drop_city_id]);
        $trip = $load->trip;

        return Inertia::render('Admin/Load', [
            'load' => [
                'id' => $load->id, 'code' => $load->load_code, 'statusId' => $load->load_status_id,
                'status' => Master::name('load_statuses', $load->load_status_id),
                'poster' => ['id' => $load->poster_party_id, 'name' => $load->poster?->display_name],
                'facts' => [
                    ['Route', ($cities[$load->pickup_city_id] ?? '').' → '.($cities[$load->drop_city_id] ?? '')],
                    ['Material', Master::name('materials', $load->material_id)],
                    ['Weight', (float) $load->payload_tons.' tons'],
                    ['Truck needed', Master::name('vehicle_types', $load->vehicle_type_id)],
                    ['Pickup date', date('d M Y', strtotime($load->pickup_date))],
                    ['Expected delivery', date('d M Y', strtotime($load->expected_delivery_date))],
                    ['Offered amount', '₹'.number_format((float) $load->offered_amount)],
                    ['Pickup address', $load->pickup_address ?: '—'],
                    ['Drop address', $load->drop_address ?: '—'],
                ],
            ],
            'bids' => $load->bids()->with('bidder')->orderBy('amount')->get()->map(fn ($b) => [
                'id' => $b->id, 'partyId' => $b->bidder_party_id, 'by' => $b->bidder?->display_name,
                'amount' => (float) $b->amount, 'status' => Master::name('bid_statuses', $b->bid_status_id),
            ]),
            'trip' => $trip ? [
                ['Carrier', $trip->carrier?->display_name],
                ['Truck', $trip->vehicle?->registration_number ?? 'Not assigned'],
                ['Driver', $trip->driver?->fullName() ?? 'Not assigned'],
                ['Trip status', Master::name('trip_statuses', $trip->trip_status_id)],
                ['Agreed amount', '₹'.number_format((float) $trip->agreed_amount)],
            ] : null,
            'canCancel' => $request->user('admin')->isPlatformAdmin()
                && in_array($load->load_status_id, [LoadStatus::Draft->value, LoadStatus::Open->value], true),
        ]);
    }

    public function cancel(Request $request, Load $load): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin->isPlatformAdmin(), 403);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        abort_unless($load->cancelByStaff(), 422, 'Only a load that is still open can be cancelled.');
        Audit::admin($admin, 'load.cancelled', 'loads', $load->id, $load->poster_party_id, ['reason' => $reason]);

        return back()->with('status', "{$load->load_code} cancelled.");
    }
}

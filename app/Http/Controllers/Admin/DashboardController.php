<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\City;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Master;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use Inertia\Inertia;
use Inertia\Response;

/** The platform at a glance. */
class DashboardController extends Controller
{
    private const MONTHS = 6;

    public function __invoke(): Response
    {
        $monthStart = date('Y-m-01 00:00:00');
        $months = array_map(fn ($back) => strtotime("first day of -$back months"), range(self::MONTHS - 1, 0));
        $since = date('Y-m-01 00:00:00', $months[0]);

        $accounts = Party::countsByStatus()->except(AccountStatus::Draft->value);
        $loads = Load::countsByStatus();
        $bids = Bid::countsByStatus();
        $fleet = Vehicle::countsByWorkStatus();
        $posted = Load::postedPerMonth($since);
        $delivered = Trip::deliveredPerMonth($since);
        $agreed = Trip::agreedTotal();
        $received = Payment::receivedTotal();

        $freight = Trip::freightPerMonth($since);
        [$onTime, $deliveredTrips] = Trip::punctuality();
        $tripCount = Trip::countNotCancelled();

        $latest = Load::latestPosted(6);
        $routes = Load::topRoutes(5);
        $cities = City::namesOf($latest->concat($routes)->flatMap(fn (Load $l) => [$l->pickup_city_id, $l->drop_city_id]));

        return Inertia::render('Admin/Dashboard', [
            'insights' => [
                'monthFreight' => (float) ($freight[date('Y-m')] ?? 0),
                'averageFreight' => $tripCount ? round($agreed / $tripCount) : 0,
                'bidsPerLoad' => $loads->sum() ? round($bids->sum() / $loads->sum(), 1) : 0,
                'onTime' => $deliveredTrips ? (int) round($onTime * 100 / $deliveredTrips) : null,
                'delivered' => $deliveredTrips,
            ],
            'topCarriers' => Trip::topCarriers(5)->map(fn ($c) => ['id' => $c->party_id, 'name' => $c->display_name, 'trips' => (int) $c->trips_count, 'freight' => (float) $c->freight]),
            'topRoutes' => $routes->map(fn (Load $r) => [
                'from' => $cities[$r->pickup_city_id] ?? '', 'to' => $cities[$r->drop_city_id] ?? '', 'loads' => (int) $r->total,
            ]),
            'accounts' => [
                'total' => $accounts->sum(),
                'approved' => $accounts[AccountStatus::Approved->value] ?? 0,
                'newThisMonth' => Party::countCreatedSince($monthStart),
                'users' => User::count(),
                'drivers' => Driver::count(),
            ],
            'trucks' => [
                'total' => $fleet->sum(),
                'available' => $fleet[VehicleStatus::Available->value] ?? 0,
                'onTrip' => $fleet[VehicleStatus::OnTrip->value] ?? 0,
                'working' => $fleet->only([VehicleStatus::OnTrip->value, VehicleStatus::Loading->value, VehicleStatus::Unloading->value, VehicleStatus::Holding->value])->sum(),
            ],
            'loads' => [
                'total' => $loads->sum(),
                'open' => $loads[LoadStatus::Open->value] ?? 0,
                'inTrip' => $loads[LoadStatus::InTrip->value] ?? 0,
                'thisMonth' => $posted[date('Y-m')] ?? 0,
                'bids' => $bids->sum(),
                'pendingBids' => $bids[BidStatus::Pending->value] ?? 0,
            ],
            'money' => ['agreed' => $agreed, 'received' => $received, 'due' => max(0, $agreed - $received)],
            'trend' => array_map(fn ($month) => [
                'month' => date('M Y', $month), 'key' => date('Y-m', $month),
                'posted' => $posted[date('Y-m', $month)] ?? 0,
                'delivered' => $delivered[date('Y-m', $month)] ?? 0,
                'freight' => (float) ($freight[date('Y-m', $month)] ?? 0),
            ], $months),
            'waiting' => [
                'accounts' => $accounts[AccountStatus::PendingReview->value] ?? 0,
                'vehicles' => Vehicle::pendingApproval()->count(),
                'reports' => Post::reportedCount(),
            ],
            'loadStatuses' => array_map(fn (LoadStatus $s) => [Master::name('load_statuses', $s->value), $loads[$s->value] ?? 0, "/admin/loads?status={$s->value}"], LoadStatus::cases()),
            'fleet' => array_map(fn (VehicleStatus $s) => [Master::name('vehicle_statuses', $s->value), $fleet[$s->value] ?? 0, "/admin/trucks?work={$s->value}"], VehicleStatus::cases()),
            'latestAccounts' => Party::latestRegistered(6)->map(fn (Party $p) => [
                'id' => $p->id, 'name' => $p->display_name, 'type' => Master::name('party_types', $p->party_type_id),
                'status' => Master::name('account_statuses', $p->account_status_id), 'statusId' => $p->account_status_id,
                'date' => date('d M Y', strtotime($p->created_at)),
            ]),
            'latestLoads' => $latest->map(fn (Load $l) => [
                'id' => $l->id, 'code' => $l->load_code, 'by' => $l->poster?->display_name,
                'from' => $cities[$l->pickup_city_id] ?? '', 'to' => $cities[$l->drop_city_id] ?? '',
                'amount' => (float) $l->offered_amount, 'status' => Master::name('load_statuses', $l->load_status_id),
                'statusId' => $l->load_status_id, 'date' => date('d M Y', strtotime($l->created_at)),
            ]),
        ]);
    }
}

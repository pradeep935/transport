<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Enums\PartyType;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\DriverLicence;
use App\Models\Load;
use App\Models\Master;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\TruckAvailability;
use App\Models\Vehicle;
use App\Services\TripService;
use App\Support\DriverData;
use App\Support\LoadData;
use App\Support\Period;
use App\Support\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** The read side of every workspace screen. */
class PageController extends Controller
{
    public function home(Workspace $ws): Response
    {
        $mine = LoadData::list(LoadData::mine($ws), $ws);

        return Inertia::render('Workspace/Home', [
            'loads' => $mine,
            'availableCount' => $ws->isCarrier() ? Load::openFor($ws->party->id)->count() : 0,
            'idleVehicles' => Vehicle::where('owner_party_id', $ws->party->id)->where('vehicle_status_id', VehicleStatus::Available->value)->count(),
            'availability' => TruckAvailability::openList($ws->isCarrier() ? $ws->party->id : null),
            'posts' => CommunityController::feed($ws, 3),
        ]);
    }

    /** The owner driver's own page: vehicle, papers and earnings. */
    public function dashboard(Workspace $ws): Response
    {
        abort_unless($ws->type === PartyType::OwnerDriver, 403);
        $vehicle = Vehicle::where('owner_party_id', $ws->party->id)->oldest('id')->first();
        $trips = Trip::where('carrier_party_id', $ws->party->id)->get();
        $month = date('Y-m');

        return Inertia::render('Driver/OwnerDashboard', [
            'driver' => DriverData::profile($ws->driver),
            'vehicle' => $vehicle ? DriverData::vehicle($vehicle) : null,
            'documents' => DriverData::documents($ws->driver, $vehicle),
            'stats' => [
                'trips' => $trips->filter(fn (Trip $t) => $t->started_at && date('Y-m', strtotime($t->started_at)) === $month)->count(),
                'earnings' => Payment::receivedBy($ws->party->id, date('Y-m-01 00:00:00')),
            ],
        ]);
    }

    /** Loads screen filter in the address => column of `loads`, and the list it takes names from. */
    private const FILTERS = [
        'from' => ['pickup_city_id', 'cities'], 'to' => ['drop_city_id', 'cities'], 'type' => ['load_type_id', 'load_types'],
        'material' => ['material_id', 'materials'], 'vehicle' => ['vehicle_type_id', 'vehicle_types'],
    ];

    public function loads(Request $request, Workspace $ws): Response
    {
        $tabs = Load::loadTabs($ws->party->id, $ws->isManufacturer());
        $tab = $this->chosen($request, $tabs);
        $query = $tabs[$tab];
        $filters = $choices = [];

        // Only the two "find a load" tabs have filters.
        if (in_array($tab, ['available', 'return'], true)) {
            foreach (self::FILTERS as $key => [$column, $table]) {
                $choices[$key] = Load::valuesOf($tabs[$tab], $column)->map(fn ($id) => ['id' => $id, 'name' => Master::name($table, $id)])->sortBy('name')->values();
                $filters[$key] = $request->integer($key) ?: '';
            }

            $query = clone $query;
            foreach (array_filter($filters) as $key => $id) {
                $query->where(self::FILTERS[$key][0], $id);
            }
        }

        return Inertia::render('Workspace/Loads', [
            'tab' => $tab,
            'counts' => collect($tabs)->map(fn ($q) => (clone $q)->count()),
            'list' => LoadData::page($query, $ws),
            'filters' => (object) $filters,
            'choices' => (object) $choices,
        ]);
    }

    public function load(Workspace $ws, Load $load): Response
    {
        Gate::authorize('view', $load);
        $load->load(LoadData::WITH);

        return Inertia::render('Workspace/Load', ['load' => LoadData::make($load, $ws)]);
    }

    public function createLoad(Workspace $ws): Response
    {
        abort_unless($ws->isManufacturer(), 403);

        return Inertia::render('Workspace/CreateLoad', [
            'options' => collect(['load_types', 'materials', 'vehicle_types', 'body_types'])->mapWithKeys(fn ($t) => [$t => Master::options($t)]),
            'cities' => City::located(),
        ]);
    }

    public function assign(Workspace $ws, Load $load, TripService $trips): Response
    {
        $load->load(LoadData::WITH);
        $trip = $load->trip;
        abort_unless($trip, 404);
        Gate::authorize('operate', $trip);
        $step = $trip->started_at ? null : TripService::step($trip);

        return Inertia::render('Workspace/Assign', [
            'load' => LoadData::make($load, $ws),
            'step' => $step,
            'steps' => TripService::STEPS,
            'vehicles' => $step === 1 ? $trips->freeVehicles($ws)->map(fn ($v) => [
                'no' => $v->registration_number, 'type' => Master::name('vehicle_types', $v->vehicle_type_id), 'payload' => Master::name('payload_classes', $v->payload_class_id),
            ]) : [],
            'drivers' => $step === 2 ? $trips->freeDrivers($ws)->map(fn (Driver $d) => ['id' => $d->id, 'name' => $d->fullName()]) : [],
        ]);
    }

    public function track(Workspace $ws): Response
    {
        return Inertia::render('Workspace/Track', [
            'loads' => LoadData::list(LoadData::mine($ws), $ws),
            'vehicles' => $ws->type->name === 'Transporter' ? $this->vehicles($ws) : [],
        ]);
    }

    public function trips(Request $request, Workspace $ws): Response
    {
        $tabs = Load::tripTabs($ws->party->id, $ws->isManufacturer());
        $tab = $this->chosen($request, $tabs);

        return Inertia::render('Workspace/Trips', [
            'tab' => $tab,
            'counts' => collect($tabs)->map(fn ($q) => (clone $q)->count()),
            'list' => LoadData::page($tabs[$tab], $ws),
        ]);
    }

    public function analytics(Workspace $ws): Response
    {
        $loads = LoadData::list(LoadData::mine($ws), $ws);
        $tripIds = collect($loads)->pluck('trip.id')->filter();

        return Inertia::render('Workspace/Analytics', [
            'loads' => $loads,
            'vehicles' => $ws->isCarrier() ? $this->vehicles($ws) : [],
            'drivers' => $ws->isCarrier() ? $this->drivers($ws) : [],
            'expenses' => Trip::expensesTotal($tripIds),
            'fuelLitres' => Trip::fuelLitres($tripIds),
            'expenseTypes' => $ws->isCarrier() ? Master::options('expense_types') : [],
        ]);
    }

    private const PAY_STATES = ['Paid', 'Pending', 'Partially Paid', 'Overdue'];

    public function payments(Request $request, Workspace $ws): Response
    {
        $tab = in_array($request->query('tab'), self::PAY_STATES, true) ? $request->query('tab') : 'Paid';
        $period = Period::from($request);
        $search = trim((string) $request->query('invoice'));
        $of = fn (string $state, \Closure $more) => Load::invoiced($ws->party->id, $ws->isManufacturer(), fn ($trip) => $more($trip->inPayState($state)));

        return Inertia::render('Workspace/Payments', [
            'tab' => $tab,
            'counts' => collect(self::PAY_STATES)->mapWithKeys(fn ($state) => [$state => $of($state, fn ($trip) => $trip)->count()]),
            // The period and the invoice number narrow the rows, not the counts on the tabs.
            'list' => LoadData::page($of($tab, fn ($trip) => $period->limit($trip, 'delivered_at')
                ->when($search !== '', fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', '%'.addcslashes($search, '%_\\').'%')))), $ws),
            'period' => ['name' => $period->name, 'from' => $period->from, 'to' => $period->to],
            'search' => $search,
        ]);
    }

    public function postTruck(Workspace $ws): Response
    {
        abort_unless($ws->isCarrier(), 403);

        return Inertia::render('Workspace/PostTruck', [
            'vehicles' => collect($this->vehicles($ws))->whereIn('state', ['Idle', 'Delivered Today', 'Unloading Point', 'Assigned Today'])->values(),
            'cities' => City::located(),
            'availability' => TruckAvailability::openList($ws->isCarrier() ? $ws->party->id : null),
        ]);
    }

    public function fleet(Workspace $ws): Response
    {
        abort_unless($ws->type->name === 'Transporter', 403);

        return Inertia::render('Workspace/Fleet', [
            'vehicles' => $this->vehicles($ws),
            'drivers' => $this->drivers($ws),
            'requests' => $this->associations($ws, AssociationStatus::Pending),
            'documents' => Document::ofVehiclesOwnedBy($ws->party->id),
            'options' => collect(['vehicle_types', 'body_types', 'body_lengths', 'payload_classes', 'permit_types', 'cargo_types'])->mapWithKeys(fn ($t) => [$t => Master::options($t)]),
        ]);
    }

    public function more(Request $request, Workspace $ws): Response
    {
        return Inertia::render('Workspace/More', [
            'profile' => [
                'name' => $ws->party->display_name, 'id' => $ws->party->public_code, 'language' => Master::name('languages', $request->user()->language_id),
                'referral' => $ws->party->referral_code, 'joined' => Party::referredCount($ws->party->id),
            ],
            'licence' => $ws->driver ? DriverLicence::forDriver($ws->driver->id)?->only('verification_status_id', 'valid_transport', 'valid_non_transport') : null,
        ]);
    }

    /** The tab named in the address, or the first one. */
    private function chosen(Request $request, array $tabs): string
    {
        $tab = $request->query('tab');

        return is_string($tab) && isset($tabs[$tab]) ? $tab : array_key_first($tabs);
    }

    private function vehicles(Workspace $ws): array
    {
        $trips = Trip::with(['cargo.poster', 'driver.user'])->where('carrier_party_id', $ws->party->id)->whereNotNull('vehicle_id')->orderBy('id')->get()->groupBy('vehicle_id');

        return Vehicle::where('owner_party_id', $ws->party->id)->latest('id')->get()->map(function (Vehicle $v) use ($trips) {
            $all = $trips->get($v->id, collect());
            $live = $all->first(fn (Trip $t) => ! $t->delivered_at && $t->trip_status_id !== 10);
            $today = $all->first(fn (Trip $t) => $t->delivered_at && date('Y-m-d', strtotime($t->delivered_at)) === date('Y-m-d'));
            $trip = $live ?? $today;
            $state = match (VehicleStatus::from($v->vehicle_status_id)) {
                VehicleStatus::OnTrip => $live && date('Y-m-d') > $live->cargo->expected_delivery_date ? 'Delayed' : 'Active',
                VehicleStatus::Loading => 'Loading Point',
                VehicleStatus::Unloading => 'Unloading Point',
                VehicleStatus::Holding => 'Holding',
                VehicleStatus::Breakdown => 'Break Down',
                VehicleStatus::Maintenance, VehicleStatus::Inactive => 'Inactive',
                VehicleStatus::Available => $live ? 'Assigned Today' : ($today ? 'Delivered Today' : 'Idle'),
            };

            return [
                'id' => $v->id, 'no' => $v->registration_number, 'type' => Master::name('vehicle_types', $v->vehicle_type_id), 'state' => $state,
                'status' => $v->vehicle_status_id, 'onTrip' => (bool) $live,
                'approval' => $v->account_status_id === AccountStatus::Approved->value ? null : Master::name('account_statuses', $v->account_status_id),
                'maker' => $trip?->cargo->poster->display_name, 'driver' => $trip?->driver?->fullName(), 'phone' => $trip?->driver?->user->mobile,
                'advance' => $trip ? (float) $trip->agreed_advance : null, 'amount' => $trip ? (float) $trip->agreed_amount : null,
                'deliverTrip' => $live?->started_at ? $live->id : null, 'delivered' => ! $live && (bool) $today,
            ];
        })->all();
    }

    private function drivers(Workspace $ws): array
    {
        return $this->associations($ws, AssociationStatus::Approved);
    }

    private function associations(Workspace $ws, AssociationStatus $status): array
    {
        $rows = DriverAssociation::ofOrganization($ws->party->organization?->id, $status);

        return Driver::with('user')->whereIn('id', $rows->keys())->orderBy('first_name')->get()->map(function (Driver $d) use ($rows) {
            $licence = DriverLicence::forDriver($d->id);
            $trips = Trip::with('cargo')->where('driver_id', $d->id)->get();
            $current = $trips->first(fn (Trip $t) => $t->started_at && ! $t->delivered_at);
            $done = $trips->whereNotNull('delivered_at');

            return [
                'id' => $d->id, 'request' => $rows[$d->id], 'name' => $d->fullName(), 'phone' => $d->user->mobile, 'code' => $d->public_code,
                'birthCity' => Master::name('cities', $d->birth_city_id),
                'preferred' => $d->preferredCities(),
                'duty' => Master::name('duty_statuses', $d->duty_status_id), 'onLeave' => $d->duty_status_id === 5, 'inactive' => $d->duty_status_id === 4,
                'licence' => $licence && $licence->verification_status_id === 4,
                'activated' => $d->account_status_id === AccountStatus::Approved->value,
                'trips' => $trips->count(),
                'onTime' => $done->isEmpty() ? null : (int) round($done->filter(fn ($t) => date('Y-m-d', strtotime($t->delivered_at)) <= $t->cargo->expected_delivery_date)->count() * 100 / $done->count()),
                'current' => $current ? "{$current->cargo->load_code}" : null,
            ];
        })->all();
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\Trip;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TripController extends Controller
{
    private const STATES = ['' => 'All', 'running' => 'Running', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'due' => 'Payment due'];

    public function index(Request $request): Response
    {
        $state = array_key_exists((string) $request->query('state'), self::STATES) ? (string) $request->query('state') : '';
        $search = trim((string) $request->query('q'));
        $list = Trip::adminList($state, $search, $this->perPage($request));

        $list->through(fn (Trip $t) => [
            'id' => $t->id, 'loadId' => $t->load_id, 'load' => $t->cargo?->load_code, 'carrier' => $t->carrier?->display_name,
            'truck' => $t->vehicle?->registration_number ?? '—', 'driver' => $t->driver?->fullName() ?? '—',
            'status' => Master::name('trip_statuses', $t->trip_status_id), 'agreed' => (float) $t->agreed_amount,
            'received' => (float) $t->received,
        ]);

        return Inertia::render('Admin/Trips', ['list' => $list, 'state' => $state, 'search' => $search, 'states' => self::STATES, 'perPage' => $this->perPage($request)]);
    }
}

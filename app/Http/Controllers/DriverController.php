<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\AssociationStatus;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\DriverLicence;
use App\Models\Master;
use App\Models\Message;
use App\Models\Organization;
use App\Models\Trip;
use App\Models\User;
use App\Models\VehicleAssignment;
use App\Support\DriverData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A driver employed by a transporter: their profile, transporter, assigned vehicle and trip, read only. */
class DriverController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $driver = $this->driver($request);

        if (! $driver) {
            return redirect('/dashboard');
        }

        $association = DriverAssociation::latestFor($driver->id);
        $approved = $association?->association_status_id === AssociationStatus::Approved->value;
        $organization = $association ? Organization::with('party')->find($association->organization_id) : null;
        $trip = Trip::with('cargo')->where('driver_id', $driver->id)->whereNull('delivered_at')->latest('id')->first();
        $vehicle = $approved ? (VehicleAssignment::vehicleOf($driver->id) ?? $trip?->vehicle) : null;
        $day = fn (?string $value) => $value ? date('d M Y', strtotime($value)) : null;

        return Inertia::render('Driver/TransporterDashboard', [
            'driver' => DriverData::profile($driver),
            'activation' => [
                'status' => Master::name('account_statuses', $driver->account_status_id),
                'active' => $driver->account_status_id === AccountStatus::Approved->value,
            ],
            'toSendAgain' => Document::ofDriver($driver)->filter->needsNewCopy()->count(),
            'association' => $association ? [
                'status' => Master::name('association_statuses', $association->association_status_id), 'approved' => $approved,
                'requestedOn' => $day($association->requested_at), 'decidedOn' => $approved ? $day($association->decided_at) : null,
                'company' => $organization->party->display_name, 'id' => $organization->party->public_code,
                'contact' => $organization->contact_mobile, 'email' => $organization->business_email,
            ] : null,
            'vehicle' => $vehicle ? DriverData::vehicle($vehicle) : null,
            'documents' => DriverData::documents($driver, $vehicle),
            'licenceVerified' => DriverLicence::forDriver($driver->id)?->verification_status_id === 4,
            'trip' => $approved && $trip ? [
                'code' => $trip->cargo->load_code, 'from' => Master::name('cities', $trip->cargo->pickup_city_id), 'to' => Master::name('cities', $trip->cargo->drop_city_id),
                'status' => Master::name('trip_statuses', $trip->trip_status_id), 'pickup' => $day($trip->cargo->pickup_date), 'due' => $day($trip->cargo->expected_delivery_date),
            ] : null,
            'threads' => Conversation::whereIn('id', Conversation::idsOfUser($driver->user_id))->latest('updated_at')->limit(10)->get()->map(fn (Conversation $c) => [
                'id' => $c->id, 'with' => User::displayName($c->otherMemberId($driver->user_id)), 'ref' => $c->loadCode(),
                'items' => Message::where('conversation_id', $c->id)->orderBy('id')->get()
                    ->map(fn (Message $m) => ['id' => $m->id, 'me' => $m->sender_user_id === $driver->user_id, 'text' => $m->body]),
            ]),
        ]);
    }

    public function message(Request $request, Conversation $conversation): RedirectResponse
    {
        $driver = $this->driver($request);
        abort_unless($driver && $conversation->hasMember($driver->user_id), 403);
        $body = $request->validate(['body' => ['required', 'string', 'max:2000']])['body'];
        Message::create(['conversation_id' => $conversation->id, 'sender_user_id' => $driver->user_id, 'body' => $body]);
        $conversation->touch();

        return back();
    }

    private function driver(Request $request): ?Driver
    {
        return Driver::where('user_id', $request->user()->id)->whereNull('party_id')->first();
    }
}

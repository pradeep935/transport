<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Services\Chat;
use App\Services\TripService;
use App\Support\Files;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TripController extends Controller
{
    public function __construct(private TripService $trips) {}

    public function vehicle(Request $request, Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->assignVehicle($trip, $ws, $request->validate(['vehicle' => ['required', 'string', 'max:13']])['vehicle']);

        return back();
    }

    public function driver(Request $request, Workspace $ws, Trip $trip, Chat $chat): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->assignDriver($trip, $ws, (int) $request->validate(['driver' => ['required', 'integer']])['driver']);
        $driverUser = $trip->refresh()->driver->user_id;

        if ($driverUser !== $ws->user->id) {
            $chat->open('driver', null, $trip->id, [$ws->user->id, $driverUser]);
        }

        return back();
    }

    public function expense(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $data = $request->validate([
            'expense_type_id' => ['required', Rule::exists('expense_types', 'id')],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'litres' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);
        $trip->addExpense((int) $data['expense_type_id'], (float) $data['amount'], isset($data['litres']) ? (float) $data['litres'] : null);

        return back()->with('status', 'Expense recorded.');
    }

    public function consent(Request $request, Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $request->validate(['confirm' => ['accepted']]);
        $this->trips->consent($trip, $ws);

        return back();
    }

    public function sendOtp(Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->sendOtp($trip);

        return back()->with('status', 'OTP sent to the driver.');
    }

    public function verifyOtp(Request $request, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->verifyOtp($trip, $request->validate(['otp' => ['required', 'digits_between:4,6']])['otp']);

        return back();
    }

    public function advance(Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->advanceReceived($trip);

        return back();
    }

    public function eway(Request $request, Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $data = $request->validate(['eway' => ['required', 'string', 'max:30'], 'document' => ['nullable', ...Files::RULES]]);
        $this->trips->eway($trip, $ws, trim($data['eway']), $request->file('document'));

        return back();
    }

    public function start(Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->start($trip, $ws);

        return redirect('/app/track?q='.$trip->cargo->load_code);
    }

    public function deliver(Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $this->trips->deliver($trip, $ws);

        return back()->with('status', 'Marked as delivered. Upload the POD to raise the invoice.');
    }

    public function pod(Request $request, Workspace $ws, Trip $trip): RedirectResponse
    {
        Gate::authorize('operate', $trip);
        $request->validate(['pod' => ['required', ...Files::RULES]]);
        $invoice = $this->trips->uploadPod($trip, $ws, $request->file('pod'));

        return back()->with('status', "POD saved. Invoice {$invoice->invoice_number} created.");
    }

    public function pay(Trip $trip): RedirectResponse
    {
        Gate::authorize('pay', $trip);
        $this->trips->pay($trip);

        return back()->with('status', 'Payment recorded.');
    }
}

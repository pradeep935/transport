<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\AccountStatus;
use App\Enums\OtpPurpose;
use App\Enums\VehicleStatus;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Master;
use App\Models\Trip;
use App\Models\TruckAvailability;
use App\Models\Vehicle;
use App\Services\Otp\OtpService;
use App\Support\Files;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FleetController extends Controller
{
    private const DOCUMENTS = ['rc', 'insurance', 'fitness', 'puc'];

    public function storeVehicle(Request $request, Workspace $ws): RedirectResponse
    {
        abort_unless($ws->type->name === 'Transporter', 403);
        $request->merge(['registration_number' => strtoupper(preg_replace('/[\s-]/', '', (string) $request->input('registration_number')))]);
        $exists = fn (string $table) => ['required', Rule::exists($table, 'id')];
        $data = $request->validate([
            'registration_number' => ['required', 'regex:/^[A-Z]{2}\d{1,2}[A-Z]{1,3}\d{4}$/', 'unique:vehicles,registration_number'],
            'vehicle_type_id' => $exists('vehicle_types'), 'body_type_id' => $exists('body_types'), 'body_length_id' => $exists('body_lengths'),
            'payload_class_id' => $exists('payload_classes'), 'permit_type_id' => $exists('permit_types'),
            'states' => ['nullable', 'string', 'max:500'],
            'availability' => ['required', 'in:'.VehicleStatus::Available->value.','.VehicleStatus::OnTrip->value.','.VehicleStatus::Maintenance->value],
            'cargo' => ['required', 'array'], 'cargo.*' => [Rule::exists('cargo_types', 'id')],
        ] + array_fill_keys(self::DOCUMENTS, ['required', ...Files::RULES]), [
            'registration_number.regex' => 'Enter a valid number, e.g. RJ14AB1234.',
            'registration_number.unique' => 'This vehicle is already added.',
            'cargo.required' => 'Select at least one cargo type.',
        ]);

        DB::transaction(function () use ($data, $request, $ws) {
            $vehicle = Vehicle::create(collect($data)->only(['registration_number', 'vehicle_type_id', 'body_type_id', 'body_length_id', 'payload_class_id', 'permit_type_id'])->all() + [
                'owner_party_id' => $ws->party->id,
                'payload_tons' => Master::minTons((int) $data['payload_class_id']),
                'vehicle_status_id' => $data['availability'],
                'account_status_id' => AccountStatus::PendingReview->value,
            ]);

            $vehicle->setCargo($data['cargo']);
            $vehicle->addPermitStates(Master::idsByNames('states', array_filter(array_map('trim', explode(',', $data['states'] ?? '')))));

            foreach (self::DOCUMENTS as $code) {
                Files::store($request->file($code), $code, $ws->user->id, ['vehicle_id' => $vehicle->id, 'party_id' => $ws->party->id]);
            }
        });

        return back()->with('status', 'Vehicle added.');
    }

    public function vehicleStatus(Request $request, Workspace $ws, Vehicle $vehicle): RedirectResponse
    {
        abort_unless($vehicle->owner_party_id === $ws->party->id, 403);
        // "On trip" is set only by starting a trip.
        $status = $request->validate(['status' => ['required', Rule::in([1, 3, 4, 5, 6, 7, 8])]])['status'];
        $vehicle->update(['vehicle_status_id' => $status]);

        return back()->with('status', 'Vehicle status updated.');
    }

    /** Adding a driver needs the code sent to that driver's phone: it is their consent. */
    public function driverOtp(Request $request, Workspace $ws, OtpService $otp): RedirectResponse
    {
        $mobile = $this->mobile($request);
        $driver = Driver::byMobile($mobile);
        // Same answer whether or not the number belongs to a driver.
        $otp->send($mobile, OtpPurpose::Login, $driver?->user_id, deliver: (bool) $driver);

        return back()->with('status', 'If a driver is registered with this number, an OTP has been sent to them.');
    }

    public function addDriver(Request $request, Workspace $ws, OtpService $otp): RedirectResponse
    {
        $mobile = $this->mobile($request);
        $code = $request->validate(['otp' => ['required', 'digits:6']])['otp'];
        $driver = Driver::byMobile($mobile);

        if (! $driver || ! $otp->verify($mobile, OtpPurpose::Login, $code)) {
            throw ValidationException::withMessages(['otp' => 'Incorrect or expired OTP.']);
        }

        DriverAssociation::approve($driver->id, $ws->party->organization->id, $ws->member->id);

        return back()->with('status', "{$driver->fullName()} added.");
    }

    public function decide(Request $request, Workspace $ws, int $association): RedirectResponse
    {
        $accept = $request->boolean('accept');
        abort_unless(DriverAssociation::decide($association, $ws->party->organization?->id, $accept, $ws->member->id), 403);
        // A transporter driver is approved by their transporter.
        Driver::whereNull('party_id')->whereKey(DriverAssociation::whereKey($association)->value('driver_id'))
            ->update(['account_status_id' => ($accept ? AccountStatus::Approved : AccountStatus::Rejected)->value]);

        return back()->with('status', $accept ? 'Driver accepted.' : 'Request rejected.');
    }

    public function postTruck(Request $request, Workspace $ws): RedirectResponse
    {
        abort_unless($ws->isCarrier(), 403);
        $data = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('owner_party_id', $ws->party->id)->where('account_status_id', AccountStatus::Approved->value)],
            'available_from' => ['required', 'date', 'after_or_equal:today'],
            'from_city_id' => ['required', Rule::exists('cities', 'id')],
            'to_city_id' => ['nullable', Rule::exists('cities', 'id')],
        ]);
        TruckAvailability::post($data + ['party_id' => $ws->party->id]);

        return back()->with('status', 'Availability posted.');
    }

    /** A file opens for its owner, and trip papers also for the other side of the trip. */
    public function document(Workspace $ws, Document $document): StreamedResponse
    {
        $trip = $document->trip_id ? Trip::with('cargo')->find($document->trip_id) : null;
        $allowed = $document->party_id === $ws->party->id
            || ($trip && in_array($ws->party->id, [$trip->carrier_party_id, $trip->cargo->poster_party_id], true));
        abort_unless($allowed, 403);

        return Storage::disk('local')->download($document->storage_key, $document->original_name);
    }

    private function mobile(Request $request): string
    {
        abort_unless(app(Workspace::class)->type->name === 'Transporter', 403);

        return $request->validate(['mobile' => ['required', 'regex:/^[6-9]\d{9}$/']], ['mobile.regex' => 'Enter a valid 10 digit mobile number.'])['mobile'];
    }
}

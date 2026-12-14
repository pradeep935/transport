<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\InvoiceStatus;
use App\Enums\LoadStatus;
use App\Enums\OtpPurpose;
use App\Enums\PaymentStatus;
use App\Enums\TripStatus;
use App\Enums\VehicleStatus;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Invoice;
use App\Models\Master;
use App\Models\Payment;
use App\Models\Trip;
use App\Models\Vehicle;
use App\Services\Otp\OtpService;
use App\Support\Files;
use App\Support\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The steps of the sheet, in order: vehicle, driver, consent, OTP, advance, e-way bill, start,
 * delivery, POD (which raises the invoice) and payment.
 */
class TripService
{
    public const STEPS = ['Vehicle', 'Driver', 'Consent', 'OTP', 'Advance', 'E-way bill', 'Start trip'];

    public function __construct(private OtpService $otp) {}

    /** 1 to 7, the next thing to do before the trip can start. */
    public static function step(Trip $trip): int
    {
        return match (true) {
            ! $trip->vehicle_id => 1,
            ! $trip->driver_id => 2,
            ! $trip->consent_at => 3,
            ! $trip->start_otp_verified_at => 4,
            ! $trip->advance_received_at => 5,
            ! $trip->eway_bill_number => 6,
            default => 7,
        };
    }

    /** The carrier's vehicles that are not on another unfinished trip. */
    public function freeVehicles(Workspace $ws)
    {
        return Vehicle::where('owner_party_id', $ws->party->id)->where('vehicle_status_id', VehicleStatus::Available->value)
            ->where('account_status_id', AccountStatus::Approved->value)
            ->whereNotIn('id', Trip::busyIds('vehicle_id'))->orderBy('registration_number')->get();
    }

    public function freeDrivers(Workspace $ws)
    {
        $query = Driver::whereNotIn('id', Trip::busyIds('driver_id'))->where('account_status_id', AccountStatus::Approved->value);

        if ($ws->party->organization) {
            $query->whereIn('id', DriverAssociation::approvedDriverIds($ws->party->organization->id));
        } else {
            $query->whereKey($ws->driver->id);
        }

        return $query->with('user')->orderBy('first_name')->get();
    }

    public function assignVehicle(Trip $trip, Workspace $ws, string $registration): void
    {
        $this->at($trip, 1);
        DB::transaction(function () use ($trip, $ws, $registration) {
            $vehicle = $this->freeVehicles($ws)->first(fn ($v) => strcasecmp($v->registration_number, trim($registration)) === 0)
                ?? throw ValidationException::withMessages(['vehicle' => 'Pick a free vehicle from the list.']);
            Vehicle::whereKey($vehicle->id)->lockForUpdate()->first();
            $trip->update(['vehicle_id' => $vehicle->id, 'trip_status_id' => TripStatus::DocumentsPending->value]);
        });
    }

    public function assignDriver(Trip $trip, Workspace $ws, int $driverId): void
    {
        $this->at($trip, 2);
        DB::transaction(function () use ($trip, $ws, $driverId) {
            Driver::whereKey($driverId)->lockForUpdate()->first();
            $driver = $this->freeDrivers($ws)->firstWhere('id', $driverId)
                ?? throw ValidationException::withMessages(['driver' => 'Pick a free driver from the list.']);
            $trip->update(['driver_id' => $driver->id]);
        });
    }

    public function consent(Trip $trip, Workspace $ws): void
    {
        $this->at($trip, 3);
        $trip->update(['consent_at' => date('Y-m-d H:i:s'), 'consent_user_id' => $ws->user->id]);
    }

    /** The code goes to the driver's phone, so the driver has to agree to the trip. */
    public function sendOtp(Trip $trip): void
    {
        $this->at($trip, 4);
        $this->otp->send($trip->driver->user->mobile, OtpPurpose::TripStart, $trip->driver->user_id);
    }

    public function verifyOtp(Trip $trip, string $code): void
    {
        $this->at($trip, 4);

        if (! $this->otp->verify($trip->driver->user->mobile, OtpPurpose::TripStart, $code)) {
            throw ValidationException::withMessages(['otp' => 'Incorrect or expired OTP.']);
        }

        $trip->update(['start_otp_verified_at' => date('Y-m-d H:i:s'), 'trip_status_id' => TripStatus::Ready->value]);
    }

    public function advanceReceived(Trip $trip): void
    {
        $this->at($trip, 5);
        DB::transaction(function () use ($trip) {
            $trip->update(['advance_received_at' => date('Y-m-d H:i:s')]);

            if ($trip->agreed_advance > 0) {
                $this->record($trip, (float) $trip->agreed_advance, true);
            }
        });
    }

    public function eway(Trip $trip, Workspace $ws, string $number, ?UploadedFile $file): void
    {
        $this->at($trip, 6);
        DB::transaction(function () use ($trip, $ws, $number, $file) {
            if ($file) {
                Files::store($file, 'eway_bill', $ws->user->id, ['trip_id' => $trip->id, 'party_id' => $ws->party->id]);
            }

            $trip->update(['eway_bill_number' => $number]);
        });
    }

    public function start(Trip $trip, Workspace $ws): void
    {
        $this->at($trip, 7);
        DB::transaction(function () use ($trip, $ws) {
            $trip->update(['started_at' => date('Y-m-d H:i:s'), 'eta_at' => date('Y-m-d 20:00:00', strtotime($trip->cargo->expected_delivery_date)), 'trip_status_id' => TripStatus::InTransit->value]);
            $trip->cargo->update(['load_status_id' => LoadStatus::InTrip->value]);
            $trip->vehicle->update(['vehicle_status_id' => VehicleStatus::OnTrip->value]);
            $trip->addHistory($ws->user->id);
        });
    }

    public function deliver(Trip $trip, Workspace $ws): void
    {
        abort_unless($trip->started_at && ! $trip->delivered_at, 409, 'This trip is not on the road.');
        DB::transaction(function () use ($trip, $ws) {
            $trip->update(['delivered_at' => date('Y-m-d H:i:s'), 'trip_status_id' => TripStatus::Delivered->value]);
            $trip->cargo->update(['load_status_id' => LoadStatus::Delivered->value]);
            $trip->vehicle->update(['vehicle_status_id' => VehicleStatus::Available->value]);
            $trip->addHistory($ws->user->id);
        });
    }

    /** Proof of delivery closes the carrier's part and raises the invoice to the load poster. */
    public function uploadPod(Trip $trip, Workspace $ws, UploadedFile $file): Invoice
    {
        abort_unless($trip->delivered_at && ! $trip->pod_document_id, 409, 'POD is not expected for this trip.');

        return DB::transaction(function () use ($trip, $ws, $file) {
            $document = Files::store($file, 'pod', $ws->user->id, ['trip_id' => $trip->id, 'party_id' => $ws->party->id]);
            $trip->update(['pod_document_id' => $document->id, 'trip_status_id' => TripStatus::Closed->value]);

            $invoice = Invoice::create([
                'invoice_number' => sprintf('INV-%d-%05d', date('Y'), $trip->id), 'trip_id' => $trip->id,
                'from_party_id' => $trip->carrier_party_id, 'to_party_id' => $trip->cargo->poster_party_id,
                'amount' => $trip->agreed_amount, 'invoice_date' => date('Y-m-d'), 'due_date' => date('Y-m-d', strtotime('+15 days')),
                'invoice_status_id' => InvoiceStatus::Pending->value,
            ]);
            $trip->payments()->update(['invoice_id' => $invoice->id]);
            $this->refreshStatus($invoice);

            return $invoice;
        });
    }

    /** Records that the outstanding amount was paid outside the app. No money moves here. */
    public function pay(Trip $trip): void
    {
        DB::transaction(function () use ($trip) {
            $invoice = Invoice::where('trip_id', $trip->id)->lockForUpdate()->firstOrFail();
            $due = $invoice->amount - $this->paid($trip);

            if ($due > 0) {
                $this->record($trip, $due, false, $invoice->id);
                $this->refreshStatus($invoice);
            }
        });
    }

    private function refreshStatus(Invoice $invoice): void
    {
        $paid = $this->paid($invoice->trip);
        $invoice->update(['invoice_status_id' => match (true) {
            $paid >= $invoice->amount => InvoiceStatus::Paid->value,
            $paid > 0 => InvoiceStatus::PartiallyPaid->value,
            default => InvoiceStatus::Pending->value,
        }]);
    }

    private function paid(Trip $trip): float
    {
        return (float) Payment::where('trip_id', $trip->id)->where('payment_status_id', PaymentStatus::Success->value)->sum('amount');
    }

    private function record(Trip $trip, float $amount, bool $advance, ?int $invoiceId = null): void
    {
        Payment::create([
            'invoice_id' => $invoiceId, 'trip_id' => $trip->id, 'payer_party_id' => $trip->cargo->poster_party_id,
            'payee_party_id' => $trip->carrier_party_id, 'amount' => $amount, 'is_advance' => $advance,
            'payment_status_id' => PaymentStatus::Success->value,
            'payment_method_id' => Master::idByCode('payment_methods', 'bank_transfer'),
            'paid_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function at(Trip $trip, int $step): void
    {
        abort_unless(! $trip->started_at && $trip->trip_status_id !== TripStatus::Cancelled->value && self::step($trip) === $step, 409, 'That step is not due now.');
    }
}

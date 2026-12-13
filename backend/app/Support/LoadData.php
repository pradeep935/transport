<?php

namespace App\Support;

use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use App\Enums\PaymentStatus;
use App\Enums\TripStatus;
use App\Models\Bid;
use App\Models\Load;
use App\Models\Master;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;

/**
 * A load with its bid, trip and invoice, shaped for the screens.
 * A carrier sees only their own bid; only the poster sees all of them.
 */
final class LoadData
{
    public const PER_PAGE = 20;

    public const WITH = ['poster', 'bids.bidder', 'trip.carrier', 'trip.vehicle', 'trip.driver.user', 'trip.invoice', 'trip.payments'];

    /** Loads this party posted, or carries, or has bid on. */
    public static function mine(Workspace $ws): Builder
    {
        return Load::with(self::WITH)->latest('id')->where(fn ($q) => $ws->isManufacturer()
            ? $q->where('poster_party_id', $ws->party->id)
            : $q->whereHas('bids', fn ($b) => $b->where('bidder_party_id', $ws->party->id)));
    }

    public static function list(Builder $query, Workspace $ws): array
    {
        return $query->get()->map(fn (Load $load) => self::make($load, $ws))->values()->all();
    }

    /** One page of a list, keeping the tab and filters in the page links. */
    public static function page(Builder $query, Workspace $ws)
    {
        return $query->with(self::WITH)->paginate(self::PER_PAGE)->withQueryString()->through(fn (Load $load) => self::make($load, $ws));
    }

    public static function make(Load $load, Workspace $ws): array
    {
        $owner = $load->poster_party_id === $ws->party->id;
        $trip = $load->trip;
        // Trip details belong to the two sides of the trip only.
        $onTrip = $trip && ($owner || $trip->carrier_party_id === $ws->party->id);
        $mine = $load->bids->firstWhere('bidder_party_id', $ws->party->id);
        $status = match (LoadStatus::from($load->load_status_id)) {
            LoadStatus::Draft, LoadStatus::Open => 'open',
            LoadStatus::Awarded => 'awarded',
            LoadStatus::InTrip => 'ontrip',
            LoadStatus::Delivered => 'delivered',
            default => 'cancelled',
        };
        $lost = ! $owner && $trip && ! $onTrip;

        return [
            'id' => $load->id,
            'code' => $load->load_code,
            'maker' => $load->poster->display_name,
            'from' => Master::name('cities', $load->pickup_city_id),
            'to' => Master::name('cities', $load->drop_city_id),
            'distance' => $load->distance_km,
            'date' => $load->pickup_date,
            'eta' => $load->expected_delivery_date,
            'type' => Master::name('load_types', $load->load_type_id),
            'material' => Master::name('materials', $load->material_id),
            'payload' => (float) $load->payload_tons,
            'vehicle' => Master::name('vehicle_types', $load->vehicle_type_id),
            'body' => Master::name('body_types', $load->body_type_id),
            'amount' => (float) ($onTrip ? $trip->agreed_amount : $load->offered_amount),
            'advance' => $onTrip ? (float) $trip->agreed_advance : ($load->advance_amount === null ? null : (float) $load->advance_amount),
            'status' => $lost ? 'lost' : $status,
            'raised' => (bool) $load->price_raised_at,
            'mine' => $owner,
            'postedAt' => date('d/m/Y, g:i A', strtotime($load->created_at)),
            'bidCount' => $load->bids->whereNotIn('bid_status_id', [BidStatus::Withdrawn->value])->count(),
            'pendingBids' => $load->bids->where('bid_status_id', BidStatus::Pending->value)->count(),
            'bids' => $owner ? $load->bids->map(fn (Bid $b) => self::bid($b))->values()->all() : [],
            'myBid' => $mine ? self::bid($mine) : null,
            'trip' => $onTrip ? self::trip($trip) : null,
        ];
    }

    private static function bid(Bid $bid): array
    {
        return [
            'id' => $bid->id,
            'by' => $bid->bidder->display_name,
            'role' => Master::name('party_types', $bid->bidder->party_type_id),
            'amount' => (float) $bid->amount,
            'advance' => $bid->advance_amount === null ? null : (float) $bid->advance_amount,
            'raised' => (bool) $bid->raised_at,
            'status' => strtolower(BidStatus::from($bid->bid_status_id)->name),
            'onTime' => self::onTime($bid->bidder_party_id),
        ];
    }

    /** Share of delivered trips that arrived by the promised date; null until there is one. */
    public static function onTime(int $partyId): ?int
    {
        $done = Trip::with('cargo')->where('carrier_party_id', $partyId)->whereNotNull('delivered_at')->get();

        return $done->isEmpty() ? null : (int) round($done->filter(fn (Trip $t) => date('Y-m-d', strtotime($t->delivered_at)) <= $t->cargo->expected_delivery_date)->count() * 100 / $done->count());
    }

    private static function trip(Trip $trip): array
    {
        $paid = (float) $trip->payments->where('payment_status_id', PaymentStatus::Success->value)->sum('amount');
        $amount = (float) $trip->agreed_amount;
        $due = $trip->invoice?->due_date;
        $live = $trip->started_at && ! $trip->delivered_at;
        $delayed = $live && date('Y-m-d') > $trip->cargo->expected_delivery_date;
        $span = $live ? max(1, (strtotime($trip->eta_at) - strtotime($trip->started_at)) / 60) : 1;

        return [
            'id' => $trip->id,
            'carrier' => $trip->carrier->display_name,
            'vehicleId' => $trip->vehicle_id,
            'vehicleNo' => $trip->vehicle?->registration_number,
            'driver' => $trip->driver?->fullName(),
            'driverPhone' => $trip->driver?->user->mobile,
            'driverCode' => $trip->driver?->public_code,
            'duty' => Master::name('duty_statuses', $trip->driver?->duty_status_id),
            'eway' => $trip->eway_bill_number,
            'advanceDone' => (bool) $trip->advance_received_at,
            'started' => $trip->started_at ? date('Y-m-d', strtotime($trip->started_at)) : null,
            'eta' => $trip->eta_at ? date('d M, g:i A', strtotime($trip->eta_at)) : null,
            'progress' => $trip->delivered_at ? 100 : ($live ? (int) max(5, min(95, (time() - strtotime($trip->started_at)) / 60 * 100 / $span)) : 0),
            'delayed' => $delayed,
            'deliveredOn' => $trip->delivered_at ? date('Y-m-d', strtotime($trip->delivered_at)) : null,
            'pod' => (bool) $trip->pod_document_id,
            'invoice' => $trip->invoice?->invoice_number,
            'paid' => $paid,
            'outstanding' => max(0, $amount - $paid),
            'payState' => $paid >= $amount ? 'Paid' : ($due && $due < date('Y-m-d') ? 'Overdue' : ($paid > 0 ? 'Partially Paid' : 'Pending')),
            'cancelled' => $trip->trip_status_id === TripStatus::Cancelled->value,
        ];
    }
}

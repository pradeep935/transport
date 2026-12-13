<?php

namespace App\Services;

use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use App\Enums\TripStatus;
use App\Models\Bid;
use App\Models\Load;
use App\Models\Trip;
use App\Support\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoadService
{
    /** One bid per party; a pending one is updated and each version is kept in bid_revisions. */
    public function bid(Load $load, Workspace $ws, float $amount, ?float $advance, bool $raised = false): Bid
    {
        return DB::transaction(function () use ($load, $ws, $amount, $advance, $raised) {
            $this->lockOpen($load);
            $bid = Bid::where('load_id', $load->id)->where('bidder_party_id', $ws->party->id)->first();

            if ($bid && $bid->bid_status_id !== BidStatus::Pending->value) {
                throw ValidationException::withMessages(['amount' => 'This bid is already closed.']);
            }

            if ($raised && $bid?->raised_at) {
                throw ValidationException::withMessages(['amount' => 'You can offer more only once.']);
            }

            $bid ??= new Bid(['load_id' => $load->id, 'bidder_party_id' => $ws->party->id]);
            $bid->fill([
                'placed_by_user_id' => $ws->user->id, 'amount' => $amount, 'advance_amount' => $advance,
                'bid_status_id' => BidStatus::Pending->value,
            ] + ($raised ? ['raised_at' => date('Y-m-d H:i:s')] : []))->save();

            $bid->addRevision($ws->user->id);

            return $bid;
        });
    }

    /** Accept one bid: the others close and a trip is created for the winner. */
    public function accept(Load $load, Bid $bid): Trip
    {
        return DB::transaction(function () use ($load, $bid) {
            $this->lockOpen($load);
            $bid->refresh();
            abort_unless($bid->load_id === $load->id && $bid->bid_status_id === BidStatus::Pending->value, 409, 'This bid can no longer be accepted.');

            $load->bids()->where('id', '!=', $bid->id)->where('bid_status_id', BidStatus::Pending->value)->update(['bid_status_id' => BidStatus::Rejected->value]);
            $bid->update(['bid_status_id' => BidStatus::Accepted->value]);
            $load->update(['load_status_id' => LoadStatus::Awarded->value]);

            return Trip::create([
                'load_id' => $load->id, 'accepted_bid_id' => $bid->id, 'carrier_party_id' => $bid->bidder_party_id,
                'trip_status_id' => TripStatus::Assigned->value, 'agreed_amount' => $bid->amount,
                'agreed_advance' => $bid->advance_amount ?? $load->advance_amount ?? 0,
            ]);
        });
    }

    private function lockOpen(Load $load): void
    {
        $status = Load::whereKey($load->id)->lockForUpdate()->value('load_status_id');

        if ($status !== LoadStatus::Open->value) {
            throw ValidationException::withMessages(['amount' => 'Bidding is closed for this load.']);
        }
    }
}

<?php

namespace App\Policies;

use App\Enums\LoadStatus;
use App\Models\Load;
use App\Models\User;
use App\Support\Workspace;

class LoadPolicy
{
    /** The poster; any carrier while it is open; afterwards only carriers who bid on it. */
    public function view(User $user, Load $load): bool
    {
        $ws = app(Workspace::class);

        if ($load->poster_party_id === $ws->party->id) {
            return $ws->can('loads');
        }

        return $ws->isCarrier() && $ws->can('loads')
            && ($load->load_status_id === LoadStatus::Open->value || $load->bids()->where('bidder_party_id', $ws->party->id)->exists());
    }

    /** Accept or reject bids and change the price. */
    public function manage(User $user, Load $load): bool
    {
        $ws = app(Workspace::class);

        return $load->poster_party_id === $ws->party->id && $ws->can('loads');
    }

    public function bid(User $user, Load $load): bool
    {
        $ws = app(Workspace::class);

        return $ws->isCarrier() && $ws->can('bids') && $load->poster_party_id !== $ws->party->id
            && $load->load_status_id === LoadStatus::Open->value;
    }
}

<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;
use App\Support\Workspace;

class TripPolicy
{
    public function view(User $user, Trip $trip): bool
    {
        $ws = app(Workspace::class);

        return $ws->can('trips') && in_array($ws->party->id, [$trip->carrier_party_id, $trip->cargo->poster_party_id], true);
    }

    /** Assignment, start, delivery and POD belong to the carrier. */
    public function operate(User $user, Trip $trip): bool
    {
        $ws = app(Workspace::class);

        return $ws->can('trips') && $trip->carrier_party_id === $ws->party->id;
    }

    /** Either side may record money that changed hands. */
    public function pay(User $user, Trip $trip): bool
    {
        $ws = app(Workspace::class);

        return $ws->can('payments') && in_array($ws->party->id, [$trip->carrier_party_id, $trip->cargo->poster_party_id], true);
    }
}

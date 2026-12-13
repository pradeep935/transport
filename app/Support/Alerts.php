<?php

namespace App\Support;

use App\Enums\PartyType;
use App\Models\Document;
use App\Models\Master;
use App\Models\Vehicle;

/** Things that need attention, worked out from the current data each time. */
final class Alerts
{
    public static function for(Workspace $ws): array
    {
        $alerts = [];
        $add = function (string $tone, string $who, string $route, string $text, string $url) use (&$alerts) {
            $alerts[] = compact('tone', 'who', 'route', 'text', 'url');
        };

        foreach (LoadData::list(LoadData::mine($ws)->needingAttention($ws->isManufacturer()), $ws) as $load) {
            $trip = $load['trip'];
            $route = "{$load['from']} → {$load['to']}";
            $who = $ws->isManufacturer() || ! $trip ? "Load {$load['code']}" : "Truck {$trip['vehicleNo']}";

            if ($load['status'] === 'ontrip' && $trip['delayed']) {
                $add('red', $who, $route, 'Trip delayed · promised by '.date('d M', strtotime($load['eta'])), "/app/track?q={$load['code']}");
            }

            if ($load['status'] === 'open' && $ws->isManufacturer() && ! $load['pendingBids']) {
                $add('yellow', "Load {$load['code']}", $route, 'No acceptable bids yet', "/app/loads/{$load['id']}");
            }

            if ($load['status'] === 'delivered' && $trip && ! $trip['pod']) {
                $add('yellow', "Load {$load['code']}", $route, 'POD pending', '/app/trips?tab=completed');
            }
        }

        if ($ws->isCarrier()) {
            $papers = $ws->type === PartyType::OwnerDriver ? '/app/dashboard' : '/app/fleet?tab=documents';
            Document::whereIn('vehicle_id', Vehicle::where('owner_party_id', $ws->party->id)->select('id'))
                ->whereNotNull('valid_upto')->whereDate('valid_upto', '<=', date('Y-m-d', strtotime('+30 days')))->get()
                ->each(fn (Document $d) => $add('yellow', Master::name('document_types', $d->document_type_id).' · '.Vehicle::find($d->vehicle_id)?->registration_number, '', 'Valid upto '.date('d M Y', strtotime($d->valid_upto)).', renew soon', $papers));
        }

        return $alerts;
    }
}

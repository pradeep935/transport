<?php

namespace App\Http\Controllers\Workspace;

use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Load;
use App\Services\Chat;
use App\Services\LoadService;
use App\Support\Geo;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoadController extends Controller
{
    public function __construct(private LoadService $loads) {}

    public function store(Request $request, Workspace $ws): RedirectResponse
    {
        abort_unless($ws->isManufacturer(), 403);
        $exists = fn (string $table) => ['required', Rule::exists($table, 'id')];
        $data = $request->validate([
            'load_type_id' => $exists('load_types'), 'material_id' => $exists('materials'), 'vehicle_type_id' => $exists('vehicle_types'),
            'body_type_id' => $exists('body_types'), 'pickup_city_id' => $exists('cities'),
            'drop_city_id' => [...$exists('cities'), 'different:pickup_city_id'],
            'payload_tons' => ['required', 'numeric', 'min:1', 'max:60'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'expected_delivery_date' => ['required', 'date', 'after_or_equal:pickup_date'],
            'offered_amount' => ['required', 'numeric', 'min:1000', 'max:10000000'],
            'advance_amount' => ['nullable', 'numeric', 'min:0', 'lte:offered_amount'],
        ], [
            'drop_city_id.different' => 'Pickup and drop city must be different.',
            'expected_delivery_date.after_or_equal' => 'Delivery date cannot be before pickup date.',
            'advance_amount.lte' => 'Advance cannot be more than the amount.',
        ]);

        $load = DB::transaction(function () use ($data, $ws) {
            $load = Load::create($data + [
                'load_code' => Str::random(20), 'poster_party_id' => $ws->party->id, 'posted_by_user_id' => $ws->user->id,
                'distance_km' => Geo::distance((int) $data['pickup_city_id'], (int) $data['drop_city_id']),
                'load_status_id' => LoadStatus::Open->value,
            ]);
            $load->update(['load_code' => 'WT'.(10000 + $load->id)]);

            return $load;
        });

        return redirect("/app/loads/{$load->id}")->with('status', "Load {$load->load_code} posted.");
    }

    public function bid(Request $request, Workspace $ws, Load $load, Chat $chat): RedirectResponse
    {
        Gate::authorize('bid', $load);

        // "offered" takes the posted price, "more" adds 1000 or 2000 to it, "own" is typed in.
        $data = $request->validate([
            'mode' => ['required', 'in:offered,more,own'],
            'extra' => ['required_if:mode,more', 'in:1000,2000'],
            'amount' => ['required_if:mode,own', 'nullable', 'numeric', 'min:1000', 'max:10000000'],
            'advance' => ['nullable', 'numeric', 'min:0', 'lte:amount'],
        ]);
        $listed = $load->advance_amount === null ? null : (float) $load->advance_amount;
        [$amount, $advance] = match ($data['mode']) {
            'offered' => [(float) $load->offered_amount, $listed],
            'more' => [$load->offered_amount + $data['extra'], $listed],
            'own' => [(float) $data['amount'], isset($data['advance']) ? (float) $data['advance'] : null],
        };

        $this->loads->bid($load, $ws, $amount, $advance, $data['mode'] === 'more');
        $chat->open('load', $load->id, null, [$load->posted_by_user_id, $ws->user->id]);

        return back()->with('status', 'Your bid has been sent.');
    }

    public function dismiss(Workspace $ws, Load $load): RedirectResponse
    {
        Gate::authorize('bid', $load);
        $load->dismissFor($ws->party->id);

        return back();
    }

    public function accept(Load $load, Bid $bid, Chat $chat): RedirectResponse
    {
        Gate::authorize('manage', $load);
        abort_unless($bid->load_id === $load->id, 404);
        $trip = $this->loads->accept($load, $bid);
        $chat->open('trip', $load->id, $trip->id, [$load->posted_by_user_id, $bid->placed_by_user_id]);

        return back()->with('status', 'Bid accepted. The carrier can now assign a vehicle.');
    }

    public function reject(Load $load, Bid $bid): RedirectResponse
    {
        Gate::authorize('manage', $load);
        abort_unless($bid->load_id === $load->id, 404);
        abort_unless($bid->bid_status_id === BidStatus::Pending->value, 409, 'This bid is already closed.');
        $bid->update(['bid_status_id' => BidStatus::Rejected->value]);

        return back();
    }

    public function raise(Request $request, Load $load): RedirectResponse
    {
        Gate::authorize('manage', $load);
        $extra = (int) $request->validate(['extra' => ['required', 'in:1000,2000']])['extra'];

        $changed = Load::whereKey($load->id)->whereNull('price_raised_at')->where('load_status_id', LoadStatus::Open->value)
            ->update(['offered_amount' => DB::raw("offered_amount + $extra"), 'price_raised_at' => date('Y-m-d H:i:s')]);
        abort_unless($changed, 409, 'The price can be raised only once, while the load is open.');

        return back()->with('status', 'Offer raised.');
    }
}

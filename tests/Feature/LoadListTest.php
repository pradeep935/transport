<?php

namespace Tests\Feature;

use App\Enums\LoadStatus;
use App\Models\Load;
use App\Models\Trip;
use App\Models\User;
use App\Services\Otp\OtpSender;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** The load lists are cut into pages and filtered by the server. */
class LoadListTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const MAKER = '9000000001';

    private const CARRIER = '9000000002';

    private const OWNER = '9812345610';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->mock(OtpSender::class)->shouldIgnoreMissing();
        $this->seed(DemoSeeder::class);
    }

    private function as(string $mobile): static
    {
        return $this->actingAs(User::where('mobile', $mobile)->firstOrFail());
    }

    public function test_a_long_list_comes_in_pages_and_the_tab_shows_the_full_count(): void
    {
        $maker = DB::table('organization_members')->join('users', 'users.id', 'organization_members.user_id')
            ->join('organizations', 'organizations.id', 'organization_members.organization_id')->where('users.mobile', self::MAKER)->value('organizations.party_id');
        $mine = Load::where('poster_party_id', $maker)->where('load_status_id', LoadStatus::Open->value);
        $open = $mine->clone()->firstOrFail();
        foreach (range(1, 25) as $n) {
            $open->replicate()->fill(['load_code' => "PAGE$n"])->save();
        }
        $total = $mine->count();

        $this->as(self::MAKER)->get('/app/loads')->assertInertia(fn (Page $page) => $page
            ->where('tab', 'posted')->where('counts.posted', $total)->has('list.data', 20)->where('list.total', $total));
        $this->as(self::MAKER)->get('/app/loads?page=2')->assertInertia(fn (Page $page) => $page->has('list.data', $total - 20));
    }

    public function test_available_loads_are_filtered_by_the_server(): void
    {
        $mumbai = DB::table('cities')->where('name', 'Mumbai')->whereNotNull('latitude')->value('id');

        $this->as(self::CARRIER)->get("/app/loads?tab=available&from=$mumbai")->assertInertia(fn (Page $page) => $page
            ->has('list.data', 1)->where('list.data.0.from', 'Mumbai')->has('choices.from'));
    }

    public function test_each_party_sees_only_its_own_trips_and_invoices(): void
    {
        $this->as(self::OWNER)->get('/app/trips?tab=active')->assertInertia(fn (Page $page) => $page->has('list.data', 1)->where('counts.upcoming', 1));
        $this->as(self::OWNER)->get('/app/payments')->assertInertia(fn (Page $page) => $page->where('list.total', 0));
        $this->as(self::CARRIER)->get('/app/payments')->assertInertia(fn (Page $page) => $page->where('counts.Paid', 1)->has('list.data', 1));
    }

    public function test_the_payment_tabs_follow_what_has_been_paid_and_the_due_date(): void
    {
        DB::table('payments')->whereIn('trip_id', DB::table('invoices')->select('trip_id'))->where('is_advance', false)->delete();
        DB::table('invoices')->update(['due_date' => date('Y-m-d', strtotime('-1 day'))]);

        $this->as(self::CARRIER)->get('/app/payments?tab=Overdue')->assertInertia(fn (Page $page) => $page
            ->where('counts.Paid', 0)->where('counts.Overdue', 1)->where('list.data.0.trip.payState', 'Overdue'));
        $this->as(self::CARRIER)->get('/app/payments?tab=Overdue&invoice=NOPE')->assertInertia(fn (Page $page) => $page->where('list.total', 0)->where('counts.Overdue', 1));
    }

    public function test_completed_work_is_listed_by_when_it_was_delivered(): void
    {
        $delivered = Load::where('load_status_id', LoadStatus::Delivered->value)
            ->whereHas('trip', fn ($trip) => $trip->where('carrier_party_id', Trip::whereHas('invoice')->value('carrier_party_id')))->oldest('id')->get();
        $delivered->each(fn (Load $load, int $n) => $load->trip->update(['delivered_at' => date('Y-m-d H:i:s', strtotime('-'.($n + 1).' days'))]));

        $this->as(self::CARRIER)->get('/app/loads?tab=completed')->assertInertia(fn (Page $page) => $page
            ->has('list.data', $delivered->count())->where('list.data.0.id', $delivered->first()->id));
    }
}

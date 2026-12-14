<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\BidStatus;
use App\Enums\LoadStatus;
use App\Models\Admin;
use App\Models\Load;
use App\Models\Trip;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminManageTest extends TestCase
{
    use RefreshDatabase;

    // Master data must be there for whichever test class migrates first.
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function admin(string $role = 'platform_admin'): Admin
    {
        return $role === 'platform_admin'
            ? Admin::where('email', DemoSeeder::ADMIN)->first()
            : Admin::create(['name' => 'Reviewer', 'email' => 'reviewer@demo.test', 'password' => 'demo12345', 'role_id' => DB::table('roles')->where('code', $role)->value('id')]);
    }

    #[DataProvider('listPages')]
    public function test_each_admin_list_opens(string $url, string $component): void
    {
        $this->actingAs($this->admin(), 'admin')->get($url)->assertInertia(fn (Page $page) => $page->component($component)->has('list.data'));
    }

    public static function listPages(): array
    {
        return [
            'loads with every filter' => ['/admin/loads?status=2&q=a&month=2026-12&bids=pending', 'Admin/Loads'],
            'trucks' => ['/admin/trucks?work=1&q=a', 'Admin/Trucks'],
            'drivers' => ['/admin/drivers?q=a', 'Admin/Drivers'],
            'trips with money due' => ['/admin/trips?state=due&q=a', 'Admin/Trips'],
            'all new accounts' => ['/admin/accounts?status=0&new=1', 'Admin/Accounts'],
        ];
    }

    public function test_admin_cancels_an_open_load_and_its_pending_bids(): void
    {
        $load = Load::where('load_status_id', LoadStatus::Open->value)->whereHas('bids')->first();

        $this->actingAs($this->admin(), 'admin')->post("/admin/loads/{$load->id}/cancel", ['reason' => 'Duplicate'])->assertSessionHasNoErrors();

        $this->assertSame(LoadStatus::Cancelled->value, $load->fresh()->load_status_id);
        $this->assertSame(0, $load->bids()->where('bid_status_id', BidStatus::Pending->value)->count());
    }

    public function test_a_load_already_on_a_trip_cannot_be_cancelled(): void
    {
        $load = Trip::first()->cargo;

        $this->actingAs($this->admin(), 'admin')->post("/admin/loads/{$load->id}/cancel", ['reason' => 'x'])->assertStatus(422);

        $this->assertSame($load->load_status_id, $load->fresh()->load_status_id);
    }

    public function test_admin_suspends_and_restores_a_truck(): void
    {
        $truck = Vehicle::where('account_status_id', AccountStatus::Approved->value)->first();

        $this->actingAs($this->admin(), 'admin')->post("/admin/trucks/{$truck->id}/toggle");
        $this->assertSame(AccountStatus::Suspended->value, $truck->fresh()->account_status_id);

        $this->post("/admin/trucks/{$truck->id}/toggle");
        $this->assertSame(AccountStatus::Approved->value, $truck->fresh()->account_status_id);
    }

    public function test_a_reviewer_cannot_cancel_loads_or_suspend_trucks(): void
    {
        $load = Load::where('load_status_id', LoadStatus::Open->value)->first();
        $truck = Vehicle::where('account_status_id', AccountStatus::Approved->value)->first();
        $this->actingAs($this->admin('platform_reviewer'), 'admin');

        $this->post("/admin/loads/{$load->id}/cancel", ['reason' => 'x'])->assertForbidden();
        $this->post("/admin/trucks/{$truck->id}/toggle")->assertForbidden();

        $this->assertSame(LoadStatus::Open->value, $load->fresh()->load_status_id);
        $this->assertSame(AccountStatus::Approved->value, $truck->fresh()->account_status_id);
    }
}

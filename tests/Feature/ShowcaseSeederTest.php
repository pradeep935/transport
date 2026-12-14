<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use App\Services\Otp\OtpSender;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ShowcaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** The data shown to a client must fill every screen and survive a second run. */
class ShowcaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->mock(OtpSender::class)->shouldIgnoreMissing();
        $this->seed(ShowcaseSeeder::class);
    }

    private function as(string $mobile): static
    {
        return $this->actingAs(User::where('mobile', $mobile)->firstOrFail());
    }

    public function test_running_it_again_adds_nothing(): void
    {
        $counts = fn () => [DB::table('users')->count(), DB::table('loads')->count(), DB::table('documents')->count(), DB::table('payments')->count()];
        $before = $counts();

        $this->seed(ShowcaseSeeder::class);

        $this->assertSame($before, $counts());
    }

    public function test_every_payment_tab_has_rows_for_the_manufacturer_and_the_transporter(): void
    {
        foreach (['9000000001', '9000000002'] as $mobile) {
            $this->as($mobile)->get('/app/payments')->assertInertia(fn (Page $page) => $page
                ->where('counts', fn ($counts) => collect($counts)->every(fn (int $count) => $count > 0)));
        }
    }

    public function test_every_screen_opens_for_each_kind_of_account(): void
    {
        $screens = ['home', 'loads', 'track', 'trips', 'messages', 'payments', 'community', 'more'];
        $accounts = [
            '9000000001' => [...$screens, 'create-load', 'analytics', 'company/profile', 'company/representatives', 'company/documents', 'company/audit'],
            '9000000002' => [...$screens, 'analytics', 'fleet', 'post-truck', 'company/assignments', 'company/documents'],
            '9812345610' => [...$screens, 'dashboard', 'post-truck'],
        ];

        foreach ($accounts as $mobile => $pages) {
            foreach ($pages as $path) {
                $this->as((string) $mobile)->get("/app/$path")->assertOk();
            }
        }
    }

    public function test_the_admin_has_registrations_and_a_report_waiting(): void
    {
        $this->actingAs(Admin::where('email', DemoSeeder::ADMIN)->firstOrFail(), 'admin');

        $this->get('/admin/accounts')->assertInertia(fn (Page $page) => $page->has('list.data', 2));
        $this->get('/admin/reports')->assertInertia(fn (Page $page) => $page->has('posts', 1));
    }
}

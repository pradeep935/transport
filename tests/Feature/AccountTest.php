<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Bid;
use App\Models\Load;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccountTest extends TestCase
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

    private function admin(): Admin
    {
        return Admin::where('email', DemoSeeder::ADMIN)->first();
    }

    public function test_a_customer_changes_their_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpass123']);

        $this->actingAs($user)->post('/account/password', ['current_password' => 'oldpass123', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_current_password_keeps_the_old_one(): void
    {
        $user = User::factory()->create(['password' => 'oldpass123']);

        $this->actingAs($user)->post('/account/password', ['current_password' => 'guess1234', 'password' => 'newpass456', 'password_confirmation' => 'newpass456'])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('oldpass123', $user->fresh()->password));
    }

    public function test_an_admin_changes_their_password(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/profile/password', ['current_password' => DemoSeeder::PASSWORD, 'password' => 'longpassword42', 'password_confirmation' => 'longpassword42'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('longpassword42', $this->admin()->password));
    }

    #[DataProvider('rejectedPasswords')]
    public function test_a_weak_admin_password_is_refused(string $password): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->post('/admin/profile/password', ['current_password' => DemoSeeder::PASSWORD, 'password' => $password, 'password_confirmation' => $password])
            ->assertSessionHasErrors('password');
    }

    public static function rejectedPasswords(): array
    {
        return ['too short' => ['short1'], 'no numbers' => ['onlyletterslong']];
    }

    public function test_an_admin_session_from_before_a_password_change_is_signed_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->withSession(["admin_password.{$admin->id}" => 'hash-of-the-old-password'])
            ->get('/admin')->assertRedirect('/admin/login');

        $this->assertGuest('admin');
    }

    public function test_changing_the_admin_email_needs_the_password(): void
    {
        $this->actingAs($this->admin(), 'admin')->post('/admin/profile', ['name' => 'Owner', 'email' => 'owner@demo.test'])
            ->assertSessionHasErrors('current_password');

        $this->assertDatabaseHas('admins', ['email' => DemoSeeder::ADMIN]);

        $this->post('/admin/profile', ['name' => 'Owner', 'email' => 'Owner@Demo.test', 'current_password' => DemoSeeder::PASSWORD])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('admins', ['name' => 'Owner', 'email' => 'owner@demo.test']);
    }

    public function test_the_admin_dashboard_shows_platform_totals(): void
    {
        $this->actingAs($this->admin(), 'admin')->get('/admin')->assertInertia(fn (Page $page) => $page->component('Admin/Dashboard')
            ->where('accounts.users', User::count())
            ->where('trucks.total', Vehicle::count())
            ->where('loads.total', Load::count())
            ->where('loads.bids', Bid::count())
            ->has('trend', 6));
    }
}

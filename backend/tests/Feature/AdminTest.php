<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\Admin;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Post;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\Vehicle;
use App\Services\TripService;
use App\Support\Totp;
use App\Support\Workspace;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\RegistersManufacturer;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase, RegistersManufacturer;

    // Master data must be there for whichever test class migrates first.
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DemoSeeder::class);
    }

    private function admin(string $role = 'platform_admin'): Admin
    {
        return $role === 'platform_admin'
            ? Admin::where('email', DemoSeeder::ADMIN)->first()
            : Admin::create(['name' => 'Reviewer', 'email' => 'reviewer@demo.test', 'password' => 'demo12345', 'role_id' => DB::table('roles')->where('code', $role)->value('id')]);
    }

    private function user(string $mobile): User
    {
        return User::where('mobile', $mobile)->first();
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('doc.pdf', "%PDF-1.4\n%%EOF");
    }

    /** A manufacturer who has just submitted, with one uploaded document to judge. */
    private function submitted(): array
    {
        $user = User::factory()->create(['signup_type_id' => 3, 'mobile' => '9555555551']);
        $this->manufacturerSteps($user, 'New Works', 'AAACN1234F', '08AAACN1234F1Z5');
        $this->actingAs($user)->post('/onboarding/review', ['declaration' => '1'])->assertSessionHasNoErrors();
        $this->app['auth']->guard('web')->logout();

        return [$user, Party::where('display_name', 'New Works')->first()];
    }

    public function test_admin_pages_need_an_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        // A customer login, even approved, is not a staff login.
        $this->actingAs($this->user('9000000002'))->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/audit')->assertRedirect('/admin/login');

        $this->post('/admin/login', ['email' => DemoSeeder::ADMIN, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->post('/admin/login', ['email' => DemoSeeder::ADMIN, 'password' => DemoSeeder::PASSWORD])->assertRedirect('/admin/audit'); // where they were going
        $this->assertAuthenticated('admin');
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.login']);
    }

    public function test_queue_and_detail_screens_open(): void
    {
        [, $party] = $this->submitted();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get('/admin')->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Accounts')->where('list.data.0.name', 'New Works'));
        $this->get('/admin?status=5&q=ABC')->assertOk()->assertInertia(fn ($page) => $page->has('list.data', 2));
        $this->get("/admin/accounts/{$party->id}")->assertOk()->assertInertia(fn ($page) => $page->component('Admin/Account')->where('decisions', ['approve', 'info', 'reject'])->has('history', 1));

        foreach (Party::pluck('id') as $id) {
            $this->get("/admin/accounts/$id")->assertOk();
        }

        $this->get('/admin/vehicles')->assertOk();
        $this->get('/admin/audit')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.viewed', 'party_id' => $party->id]);
    }

    public function test_approve_once_then_suspend_and_restore(): void
    {
        [$user, $party] = $this->submitted();
        $url = "/admin/accounts/{$party->id}";
        $this->actingAs($this->admin(), 'admin');

        $this->post($url, ['decision' => 'reject'])->assertSessionHasErrors('remarks');
        $this->post($url, ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertSame(AccountStatus::Approved->value, $party->fresh()->account_status_id);
        $this->assertDatabaseHas('organization_members', ['user_id' => $user->id, 'account_status_id' => 5]);
        // A second reviewer deciding the same submission is refused.
        $this->post($url, ['decision' => 'reject', 'remarks' => 'No'])->assertSessionHasErrors('decision');

        $this->post($url, ['decision' => 'suspend', 'remarks' => 'Complaint under check'])->assertSessionHasNoErrors();
        $this->get($url)->assertInertia(fn ($page) => $page->where('decisions', ['restore']));
        $this->assertSame('Your account is suspended. Contact Wheeltrack support.', $this->actingAs($user, 'web')->post('/app/posts', ['body' => 'x'])->getSession()->get('status'));

        $this->actingAs($this->admin(), 'admin')->post($url, ['decision' => 'approve'])->assertStatus(422);
        $this->post($url, ['decision' => 'restore'])->assertSessionHasNoErrors();
        $this->assertSame(AccountStatus::Approved->value, $party->fresh()->account_status_id);
    }

    public function test_a_reviewer_cannot_suspend(): void
    {
        $party = Party::where('display_name', 'Raj Cargo')->first();

        $this->actingAs($this->admin('platform_reviewer'), 'admin')->post("/admin/accounts/{$party->id}", ['decision' => 'suspend', 'remarks' => 'x'])->assertForbidden();
        $this->assertSame(AccountStatus::Approved->value, $party->fresh()->account_status_id);
    }

    public function test_a_rejected_document_must_be_uploaded_again(): void
    {
        $user = User::factory()->create(['signup_type_id' => 2, 'mobile' => '9555555552']);
        $city = DB::table('cities')->where('name', 'Jaipur')->first();
        $post = fn (string $step, array $data) => $this->actingAs($user, 'web')->post("/onboarding/$step", $data)->assertSessionHasNoErrors();
        $post('co-details', ['legal_name' => 'Paper Movers', 'company_type_id' => 5, 'business_nature_id' => 1, 'industry_id' => 1, 'fleet_size' => 1, 'reg_address' => 'Plot 9, Transport Nagar', 'reg_state_id' => $city->state_id, 'reg_city_id' => $city->id, 'reg_pincode' => '302003', 'op_same' => '1', 'contact_mobile' => '9555555552', 'business_email' => 'p@example.test']);
        $post('co-representative', ['rep_name' => 'A Kumar', 'rep_designation' => 'Owner', 'rep_employee_type_id' => 3, 'rep_signatory' => 'yes']);
        $post('co-identity', ['rep_id_type' => 'PAN Card', 'rep_id_number' => 'ABCDE1234F', 'identity_proof' => $this->file()]);
        $post('co-kyc', ['pan' => 'AAAPP1234F']);
        $files = ['company_pan' => $this->file(), 'address_proof' => $this->file(), 'address_proof_expiry' => now()->addYear()->toDateString(), 'authorized_proof' => $this->file(), 'bank_proof' => $this->file()];
        $post('co-documents', $files);
        $post('review', ['declaration' => '1']);

        $party = Party::where('display_name', 'Paper Movers')->first();
        $document = DB::table('documents')->join('document_types as t', 't.id', '=', 'document_type_id')->where('party_id', $party->id)->where('t.code', 'company_pan')->value('documents.id');
        $this->actingAs($this->admin(), 'admin')->get("/admin/documents/$document")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post("/admin/accounts/{$party->id}", ['decision' => 'info', 'remarks' => 'PAN card is not readable', 'documents' => [$document]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('documents', ['id' => $document, 'verification_status_id' => 6]);

        $this->actingAs($user, 'web')->get('/onboarding/status')->assertInertia(fn ($page) => $page->where('rejected', ['Company PAN Card']));
        // Resubmitting without replacing the file is not possible.
        $this->get('/onboarding/review')->assertRedirect('/onboarding/co-documents');
        $this->post('/onboarding/review', ['declaration' => '1'])->assertForbidden();
        $post('co-documents', ['company_pan' => $this->file(), 'address_proof_expiry' => now()->addYear()->toDateString()]);
        $post('review', ['declaration' => '1']);
        $this->assertSoftDeleted('documents', ['id' => $document]);
        $this->assertSame(AccountStatus::PendingReview->value, $party->fresh()->account_status_id);
    }

    public function test_a_new_vehicle_works_only_after_approval(): void
    {
        $carrier = Party::where('display_name', 'ABC Transport')->first();
        $vehicle = Vehicle::create(['owner_party_id' => $carrier->id, 'registration_number' => 'RJ14ZZ1111', 'vehicle_type_id' => 4, 'body_type_id' => 1, 'payload_class_id' => 8, 'payload_tons' => 16, 'permit_type_id' => 1, 'vehicle_status_id' => 1, 'account_status_id' => AccountStatus::PendingReview->value]);
        $workspace = Workspace::for($this->user('9000000002'));
        $free = fn () => app(TripService::class)->freeVehicles($workspace)->contains('id', $vehicle->id);

        $this->assertFalse($free());
        $this->actingAs($this->admin(), 'admin')->get('/admin/vehicles')->assertInertia(fn ($page) => $page->has('vehicles', 1));
        $this->post("/admin/vehicles/{$vehicle->id}", ['approve' => false])->assertSessionHasErrors('remarks');
        $this->post("/admin/vehicles/{$vehicle->id}", ['approve' => true])->assertSessionHasNoErrors();
        $this->assertTrue($free());
        $this->post("/admin/vehicles/{$vehicle->id}", ['approve' => false, 'remarks' => 'x'])->assertStatus(422);
    }

    public function test_a_reported_post_can_be_removed_and_its_author_blocked(): void
    {
        $this->seed(DemoSeeder::class);
        $author = $this->user('9000000002');
        $post = Post::create(['user_id' => $author->id, 'party_id' => OrganizationMember::where('user_id', $author->id)->first()->organization->party_id, 'post_type_id' => 2, 'body' => 'spam spam']);
        $this->actingAs($this->user('9000000001'))->post("/app/posts/{$post->id}/report");
        $this->actingAs($this->admin(), 'admin')->get('/admin/reports')->assertInertia(fn ($page) => $page->has('posts', 1));

        $this->actingAs($this->admin('platform_reviewer'), 'admin')->post("/admin/reports/{$post->id}", ['action' => 'user_blocked', 'reason' => 'Spam'])->assertForbidden();
        $this->actingAs($this->admin(), 'admin')->post("/admin/reports/{$post->id}", ['action' => 'user_blocked', 'reason' => 'Spam'])->assertSessionHasNoErrors();

        $this->assertNotNull($post->fresh()->hidden_at);
        $this->actingAs($author, 'web')->post('/app/posts', ['post_type_id' => 2, 'body' => 'again'])->assertSessionHasErrors('body');

        $this->actingAs($this->admin(), 'admin')->post('/admin/blocks/'.UserBlock::first()->id.'/lift');
        $this->travel(2)->seconds();
        $this->assertFalse(UserBlock::isBlocked($author->id));
    }

    public function test_only_a_platform_admin_manages_staff_and_a_disabled_login_stops_working(): void
    {
        $reviewer = $this->admin('platform_reviewer');
        $this->actingAs($reviewer, 'admin')->get('/admin/staff')->assertForbidden();

        $this->actingAs($this->admin(), 'admin')->post("/admin/staff/{$reviewer->id}/toggle");
        $this->actingAs($reviewer->fresh(), 'admin')->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['email' => $reviewer->email, 'password' => 'demo12345'])->assertSessionHasErrors('email');
    }

    public function test_with_two_factor_on_the_password_alone_does_not_sign_in(): void
    {
        $admin = $this->admin('platform_reviewer');
        $this->actingAs($admin, 'admin')->post('/admin/security/start');
        $secret = $admin->fresh()->two_factor_secret;
        $this->actingAs($admin->fresh(), 'admin')->post('/admin/security/confirm', ['code' => Totp::code($secret)])->assertSessionHasNoErrors();
        $this->post('/admin/logout');

        $login = ['email' => $admin->email, 'password' => 'demo12345'];
        $this->post('/admin/login', $login)->assertSessionHasErrors('code');
        $this->assertGuest('admin');
        $this->post('/admin/login', $login + ['code' => Totp::code($secret) === '000000' ? '111111' : '000000'])->assertSessionHasErrors('code');
        $this->post('/admin/login', $login + ['code' => Totp::code($secret)])->assertSessionHasNoErrors();
        $this->assertAuthenticated('admin');
    }

    public function test_totp_matches_the_published_test_vector(): void
    {
        // RFC 6238: secret "12345678901234567890" at 59 seconds.
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
    }
}

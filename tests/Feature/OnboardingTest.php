<?php

namespace Tests\Feature;

use App\Enums\PartyType;
use App\Models\OnboardingDraft;
use App\Models\Party;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\RegistersManufacturer;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase, RegistersManufacturer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    private function account(int $type, string $mobile): User
    {
        return User::factory()->create(['signup_type_id' => $type, 'mobile' => $mobile]);
    }

    private function city(): array
    {
        $city = DB::table('cities')->where('name', 'Jaipur')->first();

        return [$city->state_id, $city->id];
    }

    private function file(string $name = 'doc.jpg'): UploadedFile
    {
        // Real bytes, so that the type check behaves as in production.
        return UploadedFile::fake()->createWithContent($name, base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wAALCAABAAEBAREA/8QAFAABAAAAAAAAAAAAAAAAAAAAA//EABQQAQAAAAAAAAAAAAAAAAAAAAD/2gAIAQEAAD8AN//Z'));
    }

    private function step(User $user, string $step, array $data)
    {
        return $this->actingAs($user)->post("/onboarding/$step", $data);
    }

    private function driverSteps(User $user, string $model, string $licence = 'RJ1420110012345'): void
    {
        [$state, $city] = $this->city();
        $this->step($user, 'personal-details', [
            'first_name' => 'Ravi', 'last_name' => 'Meena', 'dob' => '1990-05-05', 'gender_id' => 1, 'current_address' => '12 Station Road, Jaipur',
            'permanent_same' => '1', 'state_id' => $state, 'city_id' => $city, 'pincode' => '302001', 'id_proof' => 'Aadhaar Card',
            'aadhaar_front' => $this->file(), 'aadhaar_back' => $this->file(), 'profile_photo' => $this->file(),
        ])->assertSessionHasNoErrors()->assertRedirect('/onboarding/identity');
        $this->step($user, 'identity', [])->assertRedirect('/onboarding/driving-licence');
        $this->step($user, 'driving-licence', [
            'dl_number' => $licence, 'dl_state_id' => $state, 'dl_type' => 'Transport', 'dl_issue_date' => '2012-01-01', 'dl_expiry' => now()->addYear()->toDateString(),
            'dl_front' => $this->file(), 'dl_back' => $this->file(),
        ])->assertSessionHasNoErrors();
        $this->step($user, 'operating-model', ['model' => $model])->assertSessionHasNoErrors();
    }

    private function ownerSteps(User $user): void
    {
        $this->driverSteps($user, 'owner');
        $later = now()->addYear()->toDateString();
        $this->step($user, 'vehicle', ['registration_number' => 'rj14 ab 9999', 'gps' => 'yes'])->assertSessionHasNoErrors();
        $this->step($user, 'rc', ['vehicle_type_id' => 4, 'body_type_id' => 1, 'body_length_id' => 9, 'payload_class_id' => 8, 'permit_type_id' => 1, 'rc_valid_upto' => $later, 'cargo' => [1, 2], 'rc' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'insurance', ['insurance_company' => 'ABC General', 'insurance_policy' => 'P-1', 'insurance_from' => '2026-01-01', 'insurance_upto' => $later, 'insurance' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'puc', ['puc_number' => 'PUC-1', 'puc_from' => '2026-01-01', 'puc_upto' => $later, 'puc' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'fitness-permit', ['fitness_number' => 'F-1', 'fitness_upto' => $later, 'fitness' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'compliance', [])->assertRedirect('/onboarding/review');
    }

    public function test_every_step_screen_opens_in_order_and_later_steps_are_locked(): void
    {
        $user = $this->account(1, '9111111111');

        $this->actingAs($user)->get('/dashboard')->assertRedirect('/onboarding');
        $this->actingAs($user)->get('/onboarding')->assertRedirect('/onboarding/personal-details');
        $this->actingAs($user)->get('/onboarding/personal-details')->assertOk()->assertInertia(fn ($page) => $page->component('Onboarding/Form')->has('cities')->has('sections.4'));
        $this->actingAs($user)->get('/onboarding/driving-licence')->assertRedirect('/onboarding/personal-details');
        $this->step($user, 'operating-model', ['model' => 'owner'])->assertForbidden();
        $this->actingAs($user)->get('/onboarding/co-details')->assertNotFound();

        $this->step($user, 'personal-details', ['first_name' => 'A', 'dob' => now()->subYears(10)->toDateString()])
            ->assertSessionHasErrors(['dob', 'last_name', 'id_proof', 'profile_photo']);
    }

    public function test_owner_driver_registers_is_reviewed_and_reaches_the_workspace(): void
    {
        $user = $this->account(1, '9111111112');
        $this->ownerSteps($user);

        foreach (['personal-details', 'identity', 'driving-licence', 'operating-model', 'vehicle', 'rc', 'insurance', 'puc', 'fitness-permit', 'compliance', 'review'] as $step) {
            $this->actingAs($user)->get("/onboarding/$step")->assertOk();
        }

        $this->step($user, 'review', [])->assertSessionHasErrors('declaration');
        $this->step($user, 'review', ['declaration' => '1'])->assertSessionHasNoErrors()->assertRedirect('/onboarding/status');

        $this->assertDatabaseHas('vehicles', ['registration_number' => 'RJ14AB9999', 'account_status_id' => 2]);
        $this->assertDatabaseHas('approval_requests', ['account_status_id' => 2, 'version' => 1]);
        $this->actingAs($user)->get('/onboarding/status')->assertInertia(fn ($page) => $page->component('Onboarding/Status')->where('state', 'pending')->where('workspace', true));
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/app/dashboard');
        $this->step($user, 'vehicle', ['registration_number' => 'RJ14AB1111'])->assertForbidden();
        $this->actingAs($user)->get('/onboarding/vehicle')->assertInertia(fn ($page) => $page->component('Onboarding/Readonly')->where('summary.0.label', 'Vehicle Registration')->where('side.steps.5.state', 'done'));

        // Asked for more information: the answers open again and resubmitting updates the same records.
        $this->artisan('account:decide', ['mobile' => $user->mobile, 'decision' => 'info', '--remarks' => 'Upload a clearer RC.'])->assertSuccessful();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/onboarding');
        $this->actingAs($user)->get('/onboarding/status')->assertInertia(fn ($page) => $page->where('remarks', 'Upload a clearer RC.')->where('editable', true));
        $this->step($user, 'review', ['declaration' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 1], [DB::table('parties')->count(), DB::table('vehicles')->count(), DB::table('drivers')->count()]);
        $this->assertDatabaseHas('approval_requests', ['version' => 2]);

        $this->artisan('account:decide', ['mobile' => $user->mobile, 'decision' => 'approve'])->assertSuccessful();
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/app/dashboard');
        $this->actingAs($user)->get('/app/dashboard')->assertOk();
    }

    public function test_owner_driver_opens_the_dashboard_before_finishing_and_submits_later_into_the_same_records(): void
    {
        $user = $this->account(1, '9111111119');
        $this->driverSteps($user, 'owner');

        $this->step($user, 'operating-model', ['model' => 'owner', 'dashboard' => '1'])->assertRedirect('/app/dashboard');
        $this->assertDatabaseHas('parties', ['display_name' => 'Ravi Meena', 'account_status_id' => 1]);
        $this->actingAs($user)->get('/app/dashboard')->assertOk()->assertInertia(fn ($page) => $page->where('ws.registering', true));
        $this->actingAs($user)->get('/dashboard')->assertRedirect('/onboarding');
        $this->actingAs($user)->post('/onboarding/dashboard')->assertRedirect('/app/dashboard');

        $later = now()->addYear()->toDateString();
        $this->step($user, 'vehicle', ['registration_number' => 'RJ14AB7777', 'gps' => 'yes'])->assertSessionHasNoErrors();
        $this->step($user, 'rc', ['vehicle_type_id' => 4, 'body_type_id' => 1, 'body_length_id' => 9, 'payload_class_id' => 8, 'permit_type_id' => 1, 'rc_valid_upto' => $later, 'cargo' => [1], 'rc' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'insurance', ['insurance_company' => 'ABC', 'insurance_policy' => 'P-1', 'insurance_from' => '2026-01-01', 'insurance_upto' => $later, 'insurance' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'puc', ['puc_number' => 'PUC-1', 'puc_from' => '2026-01-01', 'puc_upto' => $later, 'puc' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'fitness-permit', ['fitness_number' => 'F-1', 'fitness_upto' => $later, 'fitness' => $this->file()])->assertSessionHasNoErrors();
        $this->step($user, 'compliance', []);
        $this->step($user, 'review', ['declaration' => '1'])->assertSessionHasNoErrors();

        $this->assertSame([1, 1, 1], [DB::table('parties')->count(), DB::table('vehicles')->count(), DB::table('drivers')->count()]);
        $this->assertDatabaseHas('parties', ['account_status_id' => 2]);
    }

    public function test_dashboard_shortcut_is_refused_before_the_operating_model_is_chosen(): void
    {
        $user = $this->account(1, '9111111118');
        $this->actingAs($user)->post('/onboarding/dashboard')->assertForbidden();
    }

    public function test_transporter_company_registers_then_accepts_a_driver(): void
    {
        $company = $this->account(2, '9222222221');
        [$state, $city] = $this->city();

        $this->step($company, 'co-details', [
            'legal_name' => 'Sharma Roadlines Pvt Ltd', 'company_type_id' => 1, 'business_nature_id' => 1, 'industry_id' => 1, 'fleet_size' => 12,
            'reg_address' => 'Plot 4, Transport Nagar', 'reg_state_id' => $state, 'reg_city_id' => $city, 'reg_pincode' => '302003',
            'op_same' => '1', 'contact_mobile' => '9222222221', 'business_email' => 'ops@sharma.test',
        ])->assertSessionHasNoErrors()->assertRedirect('/onboarding/co-representative');
        $this->step($company, 'co-representative', ['rep_name' => 'Anil Sharma', 'rep_designation' => 'Director', 'rep_employee_type_id' => 3, 'rep_signatory' => 'yes'])->assertSessionHasNoErrors();
        $this->step($company, 'co-identity', ['rep_id_type' => 'PAN Card', 'rep_id_number' => 'ABCDE1234F', 'identity_proof' => $this->file()])->assertSessionHasNoErrors();
        $this->step($company, 'co-kyc', ['pan' => 'aaacs1234f', 'gstin' => '08AAACS1234F1Z5', 'cin' => 'U60231RJ2019PTC123456'])->assertSessionHasNoErrors();
        $this->step($company, 'co-documents', [
            'company_pan' => $this->file(), 'gst_certificate' => $this->file(), 'incorporation' => $this->file(),
            'address_proof' => $this->file(), 'authorized_proof' => $this->file(),
        ])->assertSessionHasErrors('address_proof_expiry');
        $this->step($company, 'co-documents', [
            'company_pan' => $this->file(), 'gst_certificate' => $this->file(), 'incorporation' => $this->file(),
            'address_proof' => $this->file(), 'address_proof_expiry' => now()->addYear()->toDateString(), 'authorized_proof' => $this->file(),
        ])->assertSessionHasNoErrors();
        $this->actingAs($company)->get('/onboarding/review')->assertOk();
        $this->step($company, 'review', ['declaration' => '1'])->assertSessionHasNoErrors();
        $this->artisan('account:decide', ['mobile' => $company->mobile, 'decision' => 'approve'])->assertSuccessful();
        $this->actingAs($company)->get('/app/home')->assertOk();
        $code = Party::where('display_name', 'Sharma Roadlines Pvt Ltd')->value('public_code');

        // The same PAN cannot register a second company.
        $other = $this->account(3, '9222222222');
        $this->manufacturerSteps($other, 'Copy Ltd', 'AAACZ1234F', '08AAACZ1234F1Z5');
        $this->step($other, 'co-kyc', ['pan' => 'AAACS1234F', 'gstin' => '08AAACZ1234F1Z5', 'cin' => 'U60231RJ2019PTC654321'])->assertSessionHasErrors('pan');

        $driver = $this->account(1, '9222222223');
        $this->driverSteps($driver, 'transporter');
        $this->step($driver, 'transporter-id', ['transporter_code' => 'WTT-404'])->assertSessionHasErrors('transporter_code');
        $this->step($driver, 'transporter-id', ['transporter_code' => strtolower($code)])->assertSessionHasNoErrors();
        $this->actingAs($driver)->get('/onboarding/transporter-details')->assertOk();
        $this->step($driver, 'transporter-details', ['confirm' => '1'])->assertSessionHasNoErrors();
        $this->step($driver, 'review', ['declaration' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($driver)->get('/onboarding/status')->assertInertia(fn ($page) => $page->where('state', 'pending'));

        $association = DB::table('driver_associations')->value('id');
        $this->actingAs($company)->post("/app/driver-requests/$association", ['accept' => true])->assertSessionHasNoErrors();
        $this->actingAs($driver)->get('/onboarding/status')->assertInertia(fn ($page) => $page->where('state', 'approved'));
        $this->assertDatabaseHas('drivers', ['user_id' => $driver->id, 'account_status_id' => 5, 'party_id' => null]);
    }

    public function test_manufacturer_gives_the_full_company_form_and_is_approved_like_a_transporter(): void
    {
        $user = $this->account(3, '9333333333');
        $this->actingAs($user)->get('/onboarding')->assertRedirect('/onboarding/co-details');
        $this->actingAs($user)->get('/onboarding/review')->assertRedirect('/onboarding/co-details');
        $this->manufacturerSteps($user, 'Verma Industries', 'aaacv1234f', '08aaacv1234f1z5');
        $this->step($user, 'review', ['declaration' => '1'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('organizations', ['legal_name' => 'Verma Industries', 'gstin' => '08AAACV1234F1Z5', 'fleet_size' => null]);
        $this->assertDatabaseHas('parties', ['display_name' => 'Verma Industries', 'party_type_id' => PartyType::Manufacturer->value]);
        $this->assertDatabaseHas('organization_members', ['name' => 'Kiran Verma']);
        $this->assertStringStartsWith('WTM-', Party::where('display_name', 'Verma Industries')->value('public_code'));
        // PAN is encrypted at rest and not copied into the review snapshot.
        // (The GSTIN contains the PAN by design, so only the PAN's own places are checked.)
        $this->assertStringNotContainsString('AAACV1234F', DB::table('organizations')->value('pan').DB::table('onboarding_drafts')->value('data'));
        $this->assertArrayNotHasKey('pan', json_decode(DB::table('approval_requests')->value('snapshot'), true));

        $this->artisan('account:decide', ['mobile' => $user->mobile, 'decision' => 'approve'])->assertSuccessful();
        $this->actingAs($user)->get('/app/create-load')->assertOk();
    }

    public function test_uploaded_files_open_only_for_their_owner(): void
    {
        $owner = $this->account(1, '9444444441');
        $this->driverSteps($owner, 'owner');
        $this->actingAs($owner)->get('/onboarding/file/profile_photo')->assertOk();

        $stranger = $this->account(1, '9444444442');
        $this->actingAs($stranger)->get('/onboarding/file/profile_photo')->assertNotFound();
        // Pointing your own draft at someone else's document ID opens nothing.
        OnboardingDraft::create(['user_id' => $stranger->id, 'data' => ['docs' => ['profile_photo' => DB::table('documents')->max('id')]]]);
        $this->actingAs($stranger)->get('/onboarding/file/profile_photo')->assertNotFound();
    }
}

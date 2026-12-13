<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\Driver;
use App\Models\OrganizationMember;
use App\Models\Party;
use App\Models\Trip;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Services\Otp\OtpSender;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private object $sent;

    private const MAKER = '9000000001';

    private const CARRIER = '9000000002';

    private const OTHER_CARRIER = '9000000005';

    private const OWNER = '9812345610';

    private const EMPLOYED = '9812345601';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        $this->sent = new class implements OtpSender
        {
            public array $codes = [];

            public function send(OtpChannel $channel, string $destination, string $code): void
            {
                $this->codes[$destination] = $code;
            }
        };
        $this->app->instance(OtpSender::class, $this->sent);
        $this->seed(DemoSeeder::class);
        $this->app['cache']->flush();
    }

    private function as(string $mobile): static
    {
        return $this->actingAs(User::where('mobile', $mobile)->firstOrFail());
    }

    private function roleId(string $code): int
    {
        return DB::table('roles')->where('code', $code)->value('id');
    }

    private function addRepresentative(string $mobile = '9700000001'): OrganizationMember
    {
        $email = "rep{$mobile}@demo.test";
        $this->as(self::CARRIER)->post('/app/company/representatives/otp', ['mobile' => $mobile, 'email' => $email])->assertSessionHasNoErrors();
        $this->as(self::CARRIER)->post('/app/company/representatives', [
            'name' => 'Neha Verma', 'designation' => 'Fleet lead', 'employee_type_id' => 1, 'is_signatory' => 0,
            'role_id' => $this->roleId('fleet_manager'), 'mobile' => $mobile, 'email' => $email,
            'mobile_otp' => $this->sent->codes[$mobile], 'email_otp' => $this->sent->codes[$email],
        ])->assertSessionHasNoErrors();

        return OrganizationMember::where('user_id', User::where('mobile', $mobile)->value('id'))->firstOrFail();
    }

    public function test_company_screens_open_for_companies_only(): void
    {
        foreach (['profile', 'representatives', 'assignments', 'documents', 'audit'] as $screen) {
            $this->as(self::CARRIER)->get("/app/company/$screen")->assertOk();
            $this->as(self::OWNER)->get("/app/company/$screen")->assertForbidden();
        }
        $this->as(self::MAKER)->get('/app/company/profile')->assertOk();
    }

    public function test_a_representative_gets_only_the_screens_of_their_role(): void
    {
        $member = $this->addRepresentative();

        $this->as('9700000001')->get('/app/company/assignments')->assertOk();
        $this->as('9700000001')->get('/app/company/representatives')->assertForbidden();
        $this->as('9700000001')->get('/app/company/audit')->assertForbidden();

        $this->as(self::CARRIER)->post("/app/company/representatives/{$member->id}", ['role_id' => $member->role_id, 'permissions' => ['audit']])->assertSessionHasNoErrors();
        $this->as('9700000001')->get('/app/company/audit')->assertOk();
        $this->as('9700000001')->get('/app/company/assignments')->assertForbidden();

        $this->as(self::CARRIER)->post("/app/company/representatives/{$member->id}/toggle");
        $this->as('9700000001')->get('/app/company/audit')->assertRedirect('/dashboard');
    }

    public function test_a_wrong_code_adds_nobody_and_another_company_cannot_touch_a_representative(): void
    {
        $this->as(self::CARRIER)->post('/app/company/representatives/otp', ['mobile' => '9700000002', 'email' => 'x@demo.test']);
        $this->as(self::CARRIER)->post('/app/company/representatives', [
            'name' => 'No One', 'designation' => 'Lead', 'employee_type_id' => 1, 'is_signatory' => 0, 'role_id' => $this->roleId('viewer'),
            'mobile' => '9700000002', 'email' => 'x@demo.test', 'mobile_otp' => '000000', 'email_otp' => '000000',
        ])->assertSessionHasErrors('mobile_otp');
        $this->assertDatabaseMissing('users', ['mobile' => '9700000002']);

        $member = $this->addRepresentative();
        $this->as(self::OTHER_CARRIER)->post("/app/company/representatives/{$member->id}/toggle")->assertForbidden();
        $this->assertNull($member->fresh()->deactivated_at);
    }

    public function test_vehicle_assignment_is_one_to_one_and_stays_inside_the_company(): void
    {
        [$first, $second] = Driver::whereIn('user_id', User::whereIn('mobile', [self::EMPLOYED, '9812345602'])->select('id'))->orderBy('id')->get()->all();
        $vehicle = Vehicle::where('registration_number', 'GJ05GH1122')->firstOrFail();

        $this->as(self::CARRIER)->post('/app/company/assignments', ['driver_id' => $first->id, 'vehicle_id' => $vehicle->id])->assertSessionHasNoErrors();
        $this->as(self::CARRIER)->post('/app/company/assignments', ['driver_id' => $second->id, 'vehicle_id' => $vehicle->id])->assertSessionHasNoErrors();

        $this->assertNull(VehicleAssignment::vehicleOf($first->id));
        $this->assertSame($vehicle->id, VehicleAssignment::vehicleOf($second->id)->id);

        $this->as(self::OTHER_CARRIER)->post('/app/company/assignments', ['driver_id' => $second->id])->assertForbidden();
        $this->as(self::OTHER_CARRIER)->post('/app/company/assignments', ['driver_id' => $second->id, 'vehicle_id' => $vehicle->id])->assertSessionHasErrors('vehicle_id');
    }

    public function test_renewing_a_document_keeps_the_old_version_and_is_logged(): void
    {
        $type = DB::table('document_types')->where('code', 'insurance')->value('id');
        $vehicle = Vehicle::where('registration_number', 'GJ05GH1122')->firstOrFail();
        $upload = fn () => $this->as(self::CARRIER)->post('/app/company/documents', [
            'vehicle_id' => $vehicle->id, 'type_id' => $type, 'valid_upto' => date('Y-m-d', strtotime('+10 days')),
            'file' => UploadedFile::fake()->create('policy.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $upload();
        $upload();

        $this->assertSame([2], Document::where('vehicle_id', $vehicle->id)->pluck('version')->all());
        $this->as(self::CARRIER)->get('/app/company/documents')->assertInertia(fn (Page $page) => $page->has('documents', 1)->has('renewals', 1)->where('documents.0.expiry', 'expiring'));
        $this->assertSame(2, AuditLog::where('action', 'Document uploaded')->count());

        $this->as(self::OTHER_CARRIER)->post('/app/company/documents', ['vehicle_id' => $vehicle->id, 'type_id' => $type, 'file' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])->assertSessionHasErrors('vehicle_id');
        $this->as(self::OTHER_CARRIER)->get('/app/documents/'.Document::where('vehicle_id', $vehicle->id)->value('id'))->assertForbidden();
    }

    public function test_profile_changes_are_limited_to_contact_details_and_logged(): void
    {
        $this->as(self::CARRIER)->post('/app/company/profile', ['contact_mobile' => '9123456780', 'fleet_size' => 12, 'legal_name' => 'Hacked'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('organizations', ['contact_mobile' => '9123456780', 'legal_name' => 'ABC Transport']);
        $this->as(self::CARRIER)->get('/app/company/audit')->assertInertia(fn (Page $page) => $page->where('entries.0.action', 'Company profile changed'));
        $this->as(self::OTHER_CARRIER)->get('/app/company/audit')->assertInertia(fn (Page $page) => $page->has('entries', 0));
    }

    public function test_owner_and_employed_drivers_each_get_their_own_dashboard(): void
    {
        $this->as(self::OWNER)->get('/app/dashboard')->assertInertia(fn (Page $page) => $page->component('Driver/OwnerDashboard')->where('vehicle.no', 'MH12AB1234'));
        $this->as(self::CARRIER)->get('/app/dashboard')->assertForbidden();

        $this->as(self::EMPLOYED)->get('/dashboard')->assertRedirect('/driver');
        $this->as(self::EMPLOYED)->get('/driver')->assertInertia(fn (Page $page) => $page->component('Driver/TransporterDashboard')
            ->where('association.company', 'ABC Transport')->where('association.approved', true)->has('trip'));
        $this->as(self::CARRIER)->get('/driver')->assertRedirect('/dashboard');
    }

    public function test_only_the_carrier_records_trip_expenses(): void
    {
        $trip = Trip::whereNotNull('started_at')->where('carrier_party_id', Party::where('display_name', 'ABC Transport')->value('id'))->firstOrFail();
        $data = ['expense_type_id' => 1, 'amount' => 4500, 'litres' => 50];

        $this->as(self::OTHER_CARRIER)->post("/app/trips/{$trip->id}/expenses", $data)->assertForbidden();
        $this->as(self::CARRIER)->post("/app/trips/{$trip->id}/expenses", $data)->assertSessionHasNoErrors();
        $this->as(self::CARRIER)->get('/app/analytics')->assertInertia(fn (Page $page) => $page->where('expenses', 4500)->where('fuelLitres', 50));
    }

    public function test_a_file_the_scanner_rejects_is_not_saved(): void
    {
        config(['files.scanner' => 'scan']);
        Process::fake(['*' => Process::result(exitCode: 1)]);
        $type = DB::table('document_types')->where('code', 'company_pan')->value('id');

        $this->as(self::CARRIER)->post('/app/company/documents', ['type_id' => $type, 'file' => UploadedFile::fake()->create('pan.pdf', 5, 'application/pdf')])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('documents', ['original_name' => 'pan.pdf']);
    }
}

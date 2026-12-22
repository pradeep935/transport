<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\VerificationStatus;
use App\Models\Admin;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Party;
use App\Models\User;
use App\Models\Verification;
use App\Services\AccountReview;
use App\Services\TripService;
use App\Support\Workspace;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class AdminDocumentTest extends TestCase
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

    private function carrier(): Party
    {
        return Workspace::for(User::where('email', 'transporter@demo.test')->firstOrFail())->party;
    }

    private function document(array $owner, VerificationStatus $status = VerificationStatus::UnderReview): Document
    {
        return Document::create($owner + [
            'document_type_id' => Document::typeId('company_pan'), 'storage_key' => 'documents/paper.pdf', 'original_name' => 'paper.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 10, 'sha256' => str_repeat('a', 64), 'verification_status_id' => $status->value,
            'uploaded_by_user_id' => User::where('email', 'transporter@demo.test')->value('id'),
        ]);
    }

    private function companyDriver(): Driver
    {
        $driver = Driver::whereIn('id', DriverAssociation::approvedDriverIds($this->carrier()->organization->id))->orderBy('id')->firstOrFail();
        $driver->update(['account_status_id' => AccountStatus::PendingReview->value]);

        return $driver;
    }

    public function test_admin_sees_submitted_documents_but_not_unfinished_sign_ups(): void
    {
        $submitted = $this->document(['party_id' => $this->carrier()->id], VerificationStatus::Pending);
        $this->document([], VerificationStatus::Pending);

        $this->actingAs($this->admin(), 'admin')->get('/admin/documents')
            ->assertInertia(fn (Page $page) => $page->component('Admin/Documents')->has('list.data', 1)->where('list.data.0.id', $submitted->id));
    }

    public function test_the_list_says_whose_document_it_is_with_the_account_id_and_what_it_is_about(): void
    {
        $carrier = $this->carrier();
        $this->document(['party_id' => $carrier->id], VerificationStatus::Pending);

        $this->actingAs($this->admin(), 'admin')->get('/admin/documents')
            ->assertInertia(fn (Page $page) => $page
                ->where('list.data.0.owner', $carrier->display_name)
                ->where('list.data.0.account', fn ($account) => str_contains($account, $carrier->public_code))
                ->where('list.data.0.aboutKind', 'company'));
    }

    public function test_admin_verifies_a_document_and_rejecting_needs_a_reason(): void
    {
        $document = $this->document(['party_id' => $this->carrier()->id]);
        $this->actingAs($this->admin(), 'admin');

        $this->post("/admin/documents/{$document->id}", ['verify' => false])->assertSessionHasErrors('reason');
        $this->post("/admin/documents/{$document->id}", ['verify' => false, 'reason' => 'Not readable'])->assertSessionHasNoErrors();
        $this->assertSame(VerificationStatus::Rejected->value, $document->refresh()->verification_status_id);
        $this->assertSame('Not readable', $document->rejection_reason);

        $this->post("/admin/documents/{$document->id}", ['verify' => true])->assertSessionHasNoErrors();
        $this->assertSame(VerificationStatus::Verified->value, $document->refresh()->verification_status_id);
        $this->assertNull($document->rejection_reason);
    }

    public function test_an_account_with_a_rejected_document_cannot_be_activated(): void
    {
        $party = $this->carrier();
        $party->update(['account_status_id' => AccountStatus::PendingReview->value]);
        $document = $this->document(['party_id' => $party->id], VerificationStatus::Rejected);

        $this->actingAs($this->admin(), 'admin')->post("/admin/accounts/{$party->id}", ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertSame(AccountStatus::PendingReview->value, $party->refresh()->account_status_id);
        $this->assertSame(VerificationStatus::Rejected->value, $document->refresh()->verification_status_id);
    }

    public function test_admin_marks_a_kyc_number_failed(): void
    {
        Verification::queue('pan', 'XXXXX1234X', ['party_id' => $this->carrier()->id]);
        $check = Verification::latest('id')->first();

        $this->actingAs($this->admin(), 'admin')->post("/admin/verifications/{$check->id}", ['verify' => false, 'reason' => 'Name differs'])->assertSessionHasNoErrors();

        $this->assertSame(VerificationStatus::Failed->value, $check->refresh()->verification_status_id);
        $this->assertNull($check->verified_at);
    }

    public function test_a_company_driver_gets_trips_only_after_activation(): void
    {
        $driver = $this->companyDriver();
        $document = $this->document(['user_id' => $driver->user_id]);
        $ws = Workspace::for(User::where('email', 'transporter@demo.test')->first());
        $free = fn () => app(TripService::class)->freeDrivers($ws)->contains('id', $driver->id);
        Driver::whereKey($driver->id)->update(['account_status_id' => AccountStatus::PendingReview->value]);
        DB::table('trips')->where('driver_id', $driver->id)->update(['driver_id' => null]);
        $this->assertFalse($free());

        $this->actingAs($this->admin(), 'admin')->get("/admin/drivers/{$driver->id}")
            ->assertInertia(fn (Page $page) => $page->component('Admin/Driver')->where('decisions', ['approve', 'reject'])->has('documents', 1));
        $this->post("/admin/drivers/{$driver->id}", ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertTrue($free());
        $this->assertSame(VerificationStatus::Verified->value, $document->refresh()->verification_status_id);
    }

    public function test_deactivating_a_driver_needs_a_reason_and_is_left_to_platform_admins(): void
    {
        $driver = $this->companyDriver();
        AccountReview::decideDriver($driver, AccountStatus::Approved, $this->admin()->id);

        $this->actingAs($this->admin(), 'admin')->post("/admin/drivers/{$driver->id}", ['decision' => 'suspend'])->assertSessionHasErrors('remarks');
        $this->post("/admin/drivers/{$driver->id}", ['decision' => 'suspend', 'remarks' => 'Licence dispute'])->assertSessionHasNoErrors();
        $this->assertSame(AccountStatus::Suspended->value, $driver->refresh()->account_status_id);

        $this->expectException(ValidationException::class);
        AccountReview::decideDriver($driver, AccountStatus::Rejected, $this->admin()->id);
    }
}

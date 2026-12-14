<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\VerificationStatus;
use App\Models\Document;
use App\Models\Driver;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MyDocumentTest extends TestCase
{
    use RefreshDatabase;

    // Master data must be there for whichever test class migrates first.
    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        Storage::fake('local');
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function driver(User $user): Driver
    {
        return Driver::where('user_id', $user->id)->firstOrFail();
    }

    private function document(Driver $driver, VerificationStatus $status, array $values = []): Document
    {
        return Document::create($values + [
            'user_id' => $driver->user_id, 'party_id' => $driver->party_id, 'document_type_id' => Document::typeId('driving_licence'),
            'storage_key' => 'documents/dl.pdf', 'original_name' => 'dl.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 10,
            'sha256' => str_repeat('a', 64), 'verification_status_id' => $status->value, 'uploaded_by_user_id' => $driver->user_id,
            'version' => 1,
        ]);
    }

    private function file(): UploadedFile
    {
        return UploadedFile::fake()->create('new.pdf', 20, 'application/pdf');
    }

    #[DataProvider('drivers')]
    public function test_a_driver_sends_a_rejected_document_again(string $email): void
    {
        $user = $this->user($email);
        $old = $this->document($this->driver($user), VerificationStatus::Rejected);

        $this->actingAs($user)->post("/my-documents/{$old->id}", ['file' => $this->file()])->assertSessionHasNoErrors();

        $new = Document::latest('id')->first();
        $this->assertSoftDeleted($old);
        $this->assertSame(VerificationStatus::UnderReview->value, $new->verification_status_id);
        $this->assertSame(2, $new->version);
        Storage::disk('local')->assertExists($new->storage_key);
    }

    public static function drivers(): array
    {
        return ['owner driver' => ['driver@demo.test'], 'company driver' => ['imran@demo.test']];
    }

    public function test_the_page_offers_upload_only_for_rejected_or_expired_documents(): void
    {
        $user = $this->user('imran@demo.test');
        $driver = $this->driver($user);
        $verified = $this->document($driver, VerificationStatus::Verified);
        $expired = $this->document($driver, VerificationStatus::Verified, ['valid_upto' => '2020-01-01']);

        $this->actingAs($user)->get('/my-documents')->assertInertia(fn (Page $page) => $page->component('MyDocuments')
            ->where('documents.0.canSend', false)->where('documents.1.canSend', true));

        $this->post("/my-documents/{$verified->id}", ['file' => $this->file()])->assertStatus(422);
        $this->post("/my-documents/{$expired->id}", ['file' => $this->file()])->assertSessionHasErrors('valid_upto');
    }

    public function test_a_driver_cannot_replace_someone_elses_document(): void
    {
        $document = $this->document($this->driver($this->user('imran@demo.test')), VerificationStatus::Rejected);

        $this->actingAs($this->user('driver@demo.test'))->post("/my-documents/{$document->id}", ['file' => $this->file()])->assertForbidden();
        $this->assertNotSoftDeleted($document);
    }

    public function test_a_rejected_company_driver_returns_to_the_review_queue(): void
    {
        $user = $this->user('imran@demo.test');
        $driver = $this->driver($user);
        $driver->update(['account_status_id' => AccountStatus::Rejected->value]);
        $document = $this->document($driver, VerificationStatus::Rejected);

        $this->actingAs($user)->post("/my-documents/{$document->id}", ['file' => $this->file()])->assertSessionHasNoErrors();

        $this->assertSame(AccountStatus::PendingReview->value, $driver->refresh()->account_status_id);
    }
}

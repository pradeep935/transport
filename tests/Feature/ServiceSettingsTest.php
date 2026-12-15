<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ServiceSetting;
use App\Services\Otp\TextMail;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Keys of outside services live in the database and are managed from the admin panel. */
class ServiceSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    private function admin(): static
    {
        return $this->actingAs(Admin::where('email', DemoSeeder::ADMIN)->firstOrFail(), 'admin');
    }

    private function smtp(array $values = [], array $more = []): array
    {
        return ['is_active' => true, 'values' => $values + ['host' => 'smtp.example.com', 'port' => '587', 'username' => 'mailer', 'password' => 's3cret-key', 'from_address' => 'no-reply@example.com']] + $more;
    }

    public function test_a_saved_key_is_encrypted_and_never_sent_back(): void
    {
        $this->admin()->post('/admin/services/mail', $this->smtp())->assertSessionHasNoErrors();

        $this->assertStringNotContainsString('s3cret-key', DB::table('service_settings')->where('code', 'mail')->value('settings'));
        $this->assertStringNotContainsString('s3cret-key', (string) DB::table('audit_logs')->where('action', 'service.updated')->value('details'));
        $this->get('/admin/services')->assertDontSee('s3cret-key')->assertInertia(fn (Page $page) => $page
            ->where('services.1.code', 'mail')->where('services.1.fields.3.value', '')->where('services.1.fields.3.saved', true));
    }

    public function test_a_blank_key_keeps_the_saved_one_until_it_is_removed(): void
    {
        $this->admin()->post('/admin/services/mail', $this->smtp());

        $this->post('/admin/services/mail', $this->smtp(['password' => '', 'host' => 'smtp.new.example.com']));
        $this->assertSame('s3cret-key', ServiceSetting::active('mail')['password']);
        $this->assertSame('smtp.new.example.com', ServiceSetting::active('mail')['host']);

        $this->post('/admin/services/mail', $this->smtp(['password' => ''], ['clear' => ['password']]));
        $this->assertArrayNotHasKey('password', ServiceSetting::active('mail'));
    }

    public function test_only_a_platform_admin_can_see_or_change_keys(): void
    {
        $reviewer = Admin::create(['name' => 'Reviewer', 'email' => 'reviewer@demo.test', 'password' => 'demo12345', 'role_id' => DB::table('roles')->where('code', 'platform_reviewer')->value('id')]);

        $this->get('/admin/services')->assertRedirect('/admin/login');
        $this->actingAs($reviewer, 'admin')->get('/admin/services')->assertForbidden();
        $this->post('/admin/services/mail', $this->smtp())->assertForbidden();
        $this->assertDatabaseCount('service_settings', 0);
    }

    public function test_an_email_otp_goes_through_the_saved_account(): void
    {
        Mail::fake();
        ServiceSetting::forCode('mail')->fill(['settings' => $this->smtp()['values'], 'is_active' => true])->save();

        $this->post('/forgot/send', ['mode' => 'userid', 'identifier' => 'maker@demo.test'])->assertSessionHasNoErrors();

        Mail::assertSent(TextMail::class, fn (TextMail $mail) => $mail->hasTo('maker@demo.test') && preg_match('/\b\d{6}\b/', $mail->text) === 1);
    }

    public function test_saved_contact_details_reach_the_website(): void
    {
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('contact', ['phone' => ServiceSetting::DEFAULT_PHONE]));

        $this->admin()->post('/admin/services/contact', ['values' => ['phone' => '+91 98290 00000', 'instagram_url' => 'https://instagram.com/wheeltrack']])->assertSessionHasNoErrors();
        $this->post('/admin/services/contact', ['values' => ['instagram_url' => 'not a link']])->assertSessionHasErrors('values.instagram_url');

        $this->get('/')->assertInertia(fn (Page $page) => $page->where('contact.phone', '+91 98290 00000'));
    }

    public function test_the_call_number_falls_back_to_a_default_until_the_admin_saves_one(): void
    {
        ServiceSetting::where('code', 'contact')->delete();

        $this->get('/')->assertInertia(fn (Page $page) => $page->where('contact.phone', ServiceSetting::DEFAULT_PHONE));
    }
}

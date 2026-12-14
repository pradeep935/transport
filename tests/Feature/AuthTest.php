<?php

namespace Tests\Feature;

use App\Enums\OtpChannel;
use App\Enums\SignupType;
use App\Models\User;
use App\Services\Otp\OtpSender;
use App\Services\Otp\PhpMail;
use App\Services\Otp\SettingsOtpSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private object $sent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->sent = new class implements OtpSender
        {
            public array $codes = [];

            public int $count = 0;

            public function send(OtpChannel $channel, string $destination, string $code): void
            {
                $this->codes[$destination] = $code;
                $this->count++;
            }
        };
        $this->app->instance(OtpSender::class, $this->sent);
    }

    private function start(string $mobile = '9876543210', string $email = 'new@example.com', SignupType $type = SignupType::Driver)
    {
        return $this->post('/register', ['signup_type_id' => $type->value, 'language_id' => 1, 'mobile' => $mobile, 'email' => $email]);
    }

    private function verifyBoth(string $mobile = '9876543210', string $email = 'new@example.com'): void
    {
        $this->post('/register/verify', ['channel' => 'mobile', 'code' => $this->sent->codes[$mobile]]);
        $this->post('/register/verify', ['channel' => 'email', 'code' => $this->sent->codes[$email]]);
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '111111' : '000000';
    }

    public function test_register_verifies_both_contacts_then_creates_the_account_with_consents(): void
    {
        $this->start()->assertRedirect('/register');
        $this->verifyBoth();

        $this->post('/register/complete', ['password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => true, 'privacy' => true])->assertRedirect('/dashboard');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNotSame('secret123', $user->password);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(2, DB::table('consents')->where('user_id', $user->id)->count());
        $this->assertStringNotContainsString($this->sent->codes['9876543210'], (string) DB::table('otp_codes')->value('code_hash'));
    }

    public function test_company_registration_records_the_company_policies(): void
    {
        $this->start(type: SignupType::Transporter);
        $this->verifyBoth();
        $this->post('/register/complete', ['password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => true, 'privacy' => true]);

        $types = DB::table('consents')->join('policy_versions', 'policy_versions.id', '=', 'consents.policy_version_id')->orderBy('policy_type_id')->pluck('policy_type_id')->all();
        $this->assertSame([4, 5], $types);
    }

    public function test_account_cannot_be_created_without_verification_consent_or_a_good_password(): void
    {
        $good = ['password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => true, 'privacy' => true];

        $this->start();
        $this->post('/register/complete', $good)->assertRedirect('/register');
        $this->verifyBoth();
        $this->post('/register/complete', ['terms' => false] + $good)->assertSessionHasErrors('terms');
        $this->post('/register/complete', ['password' => 'short', 'password_confirmation' => 'short'] + $good)->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_without_an_otp_provider_a_live_site_explains_instead_of_crashing(): void
    {
        Exceptions::fake();
        $this->app['env'] = 'production';

        $this->expectException(ValidationException::class);
        app(SettingsOtpSender::class)->send(OtpChannel::Sms, '9876543210', '123456');
    }

    public function test_the_test_code_stands_in_for_the_mobile_otp_when_registering(): void
    {
        config(['otp.mobile_test_code' => '1234']);

        $this->start()->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('9876543210', $this->sent->codes);
        $this->post('/register/verify', ['channel' => 'mobile', 'code' => '1234'])->assertSessionHasNoErrors();
    }

    public function test_the_test_code_never_opens_an_account_at_login(): void
    {
        config(['otp.mobile_test_code' => '123456']);
        $user = User::factory()->create(['mobile' => '9876543210']);

        $this->post('/login/otp', ['mobile' => $user->mobile]);

        $this->assertNotSame('123456', $this->sent->codes[$user->mobile]);
    }

    public function test_email_otp_uses_php_mail_when_no_smtp_account_is_saved(): void
    {
        config(['otp.php_mail_from' => 'no-reply@example.com']);
        $this->mock(PhpMail::class)->shouldReceive('send')->once()
            ->withArgs(fn (string $to, string $subject, string $text, string $from) => $to === 'new@example.com' && str_contains($text, '123456') && $from === 'no-reply@example.com');

        app(SettingsOtpSender::class)->send(OtpChannel::Email, 'new@example.com', '123456');
    }

    public function test_otp_expires(): void
    {
        $this->start();
        DB::table('otp_codes')->update(['expires_at' => date('Y-m-d H:i:s', time() - 1)]);

        $this->post('/register/verify', ['channel' => 'mobile', 'code' => $this->sent->codes['9876543210']])->assertSessionHasErrors('code_mobile');
    }

    public function test_otp_stops_working_after_too_many_wrong_tries(): void
    {
        $this->start();
        $code = $this->sent->codes['9876543210'];

        for ($i = 0; $i < config('otp.max_attempts'); $i++) {
            $this->post('/register/verify', ['channel' => 'mobile', 'code' => $this->wrong($code)])->assertSessionHasErrors('code_mobile');
        }

        $this->post('/register/verify', ['channel' => 'mobile', 'code' => $code])->assertSessionHasErrors('code_mobile');
    }

    public function test_only_the_newest_otp_works_and_requests_are_limited(): void
    {
        $this->start();
        $first = $this->sent->codes['9876543210'];

        $this->post('/register/resend', ['channel' => 'mobile'])->assertSessionHasErrors('otp');   // too soon

        for ($i = 2; $i <= config('otp.max_per_hour'); $i++) {
            $this->travel(config('otp.resend_seconds') + 1)->seconds();
            $this->post('/register/resend', ['channel' => 'mobile'])->assertSessionHasNoErrors();
        }

        $this->travel(config('otp.resend_seconds') + 1)->seconds();
        $this->post('/register/resend', ['channel' => 'mobile'])->assertSessionHasErrors('otp');   // hourly limit

        $latest = $this->sent->codes['9876543210'];
        if ($first !== $latest) {
            $this->post('/register/verify', ['channel' => 'mobile', 'code' => $first])->assertSessionHasErrors('code_mobile');
        }
        $this->post('/register/verify', ['channel' => 'mobile', 'code' => $latest])->assertSessionHasNoErrors();
    }

    public function test_an_existing_account_is_revealed_only_after_the_otp(): void
    {
        User::factory()->create(['mobile' => '9876543210']);

        $this->start()->assertRedirect('/register');
        $this->post('/register/verify', ['channel' => 'mobile', 'code' => $this->sent->codes['9876543210']])->assertRedirect('/login');
        $this->assertSame(1, User::count());
    }

    public function test_login_with_mobile_or_email_and_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        foreach ([$user->mobile, strtoupper($user->email)] as $identifier) {
            $this->post('/login', ['identifier' => $identifier, 'password' => 'secret123'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_password_guessing_is_blocked(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['identifier' => $user->mobile, 'password' => 'nope'])->assertSessionHasErrors('identifier');
        }

        $this->post('/login', ['identifier' => $user->mobile, 'password' => 'secret123'])->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_login_with_otp(): void
    {
        $user = User::factory()->create();

        $this->post('/login/otp', ['mobile' => $user->mobile]);
        $this->post('/login/otp/verify', ['code' => $this->sent->codes[$user->mobile]])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_number_gets_the_same_answer_and_no_message(): void
    {
        $known = User::factory()->create();
        $expected = $this->post('/login/otp', ['mobile' => $known->mobile])->getSession()->get('status');
        $sentBefore = $this->sent->count;

        $response = $this->post('/login/otp', ['mobile' => '9000000000']);

        $this->assertSame($expected, $response->getSession()->get('status'));
        $this->assertSame($sentBefore, $this->sent->count);
    }

    public function test_forgot_password_changes_it_and_signs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        DB::table('sessions')->insert(['id' => 'other-device', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->post('/forgot/send', ['mode' => 'password', 'identifier' => $user->mobile]);
        $this->post('/forgot/password', ['code' => $this->sent->codes[$user->mobile], 'password' => 'changed456', 'password_confirmation' => 'changed456'])->assertRedirect('/login');

        $this->assertTrue(Hash::check('changed456', $user->fresh()->password));
        $this->assertSame(0, DB::table('sessions')->where('id', 'other-device')->count());
    }

    public function test_forgot_user_id_shows_it_only_after_the_email_otp(): void
    {
        $user = User::factory()->create();

        $this->post('/forgot/send', ['mode' => 'userid', 'identifier' => $user->email]);
        $code = $this->sent->codes[$user->email];
        $this->post('/forgot/user-id', ['code' => $this->wrong($code)])->assertSessionHasErrors('code')->assertSessionMissing('found');
        $this->post('/forgot/user-id', ['code' => $code])->assertSessionHas('found', ['mobile' => $user->mobile, 'email' => $user->email]);
    }

    public function test_dashboard_needs_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }
}

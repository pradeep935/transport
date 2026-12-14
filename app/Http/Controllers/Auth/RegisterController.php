<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Language;
use App\Enums\OtpPurpose;
use App\Enums\PolicyType;
use App\Enums\SignupType;
use App\Http\Controllers\Controller;
use App\Models\Master;
use App\Models\PolicyVersion;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Register in three steps: contact details, both OTPs, then password and consent.
 * Nothing is written to `users` until the last step; until then it lives in the session.
 */
class RegisterController extends Controller
{
    private const KEEP_MINUTES = 30;

    public function __construct(private OtpService $otp) {}

    public function show(Request $request): Response
    {
        $state = $this->state($request);
        $type = SignupType::tryFrom($state['signup_type_id'] ?? 0);

        return Inertia::render('Auth/Register', [
            'types' => Master::options('signup_types'),
            'languages' => Master::options('languages'),
            'chosen' => SignupType::tryFrom((int) $request->query('type'))?->value,
            'pending' => $state ? [
                'mobile' => $state['mobile'], 'email' => $state['email'],
                'mobileVerified' => $state['mobile_verified'], 'emailVerified' => $state['email_verified'],
            ] : null,
            'policies' => $type ? $this->policies($type)->map(fn ($p) => ['name' => $p->name, 'sections' => json_decode($p->body, true)])->values() : [],
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'signup_type_id' => ['required', Rule::enum(SignupType::class)],
            'language_id' => ['required', Rule::enum(Language::class)],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['required', 'email', 'max:255'],
        ], ['mobile.regex' => 'Enter a valid 10 digit mobile number.']);

        $data['email'] = strtolower($data['email']);
        $this->otp->send($data['mobile'], OtpPurpose::Register);
        $this->otp->send($data['email'], OtpPurpose::Register);

        $request->session()->put('register', $data + ['mobile_verified' => false, 'email_verified' => false, 'at' => time()]);

        return to_route('register');
    }

    public function resend(Request $request): RedirectResponse
    {
        $channel = $request->validate(['channel' => ['required', 'in:mobile,email']])['channel'];
        $state = $this->state($request) ?? abort(419);

        $this->otp->send($state[$channel], OtpPurpose::Register);

        return to_route('register')->with('status', 'A new OTP has been sent.');
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['channel' => ['required', 'in:mobile,email'], 'code' => ['required', 'digits_between:4,6']]);
        $state = $this->state($request) ?? abort(419);
        $channel = $data['channel'];

        if (! $this->otp->verify($state[$channel], OtpPurpose::Register, $data['code'])) {
            throw ValidationException::withMessages(["code_$channel" => 'Incorrect or expired OTP.']);
        }

        $state["{$channel}_verified"] = true;
        $request->session()->put('register', $state);

        // Only someone who has proved they own the contact learns that an account already uses it.
        if (User::withTrashed()->where($channel, $state[$channel])->exists()) {
            $request->session()->forget('register');

            return to_route('login')->with('status', 'An account already exists with these details. Please log in.');
        }

        return to_route('register');
    }

    public function restart(Request $request): RedirectResponse
    {
        // Keep the kind of registration they had picked.
        $type = $request->session()->pull('register')['signup_type_id'] ?? null;

        return to_route('register', array_filter(['type' => $type]));
    }

    public function complete(Request $request): RedirectResponse
    {
        $state = $this->state($request);

        if (! $state || ! $state['mobile_verified'] || ! $state['email_verified']) {
            return to_route('register');
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
        ]);

        try {
            $user = DB::transaction(function () use ($request, $state, $data) {
                $user = User::create([
                    'mobile' => $state['mobile'], 'email' => $state['email'], 'password' => $data['password'],
                    'language_id' => $state['language_id'], 'signup_type_id' => $state['signup_type_id'],
                ]);
                $now = date('Y-m-d H:i:s');
                $user->forceFill(['mobile_verified_at' => $now, 'email_verified_at' => $now, 'last_login_at' => $now])->save();

                foreach ($this->policies(SignupType::from($state['signup_type_id'])) as $policy) {
                    User::recordConsent($user->id, $policy->id, $request->ip());
                }

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            $request->session()->forget('register');

            return to_route('login')->with('status', 'An account already exists with these details. Please log in.');
        }

        Auth::login($user);
        $request->session()->forget('register');
        $request->session()->regenerate();

        return to_route('dashboard');
    }

    private function state(Request $request): ?array
    {
        $state = $request->session()->get('register');

        return $state && $state['at'] > time() - self::KEEP_MINUTES * 60 ? $state : null;
    }

    /** The latest terms and privacy text for this kind of registration. */
    private function policies(SignupType $type)
    {
        $types = $type === SignupType::Driver ? [PolicyType::Terms, PolicyType::Privacy] : [PolicyType::CompanyTerms, PolicyType::CompanyPrivacy];

        return collect($types)->map(fn (PolicyType $policy) => PolicyVersion::latestPublished($policy->value));
    }
}

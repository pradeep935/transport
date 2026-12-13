<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request): Response
    {
        return Inertia::render('Auth/Login', ['otpMobile' => $request->session()->get('login_mobile')]);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate(['identifier' => ['required', 'string', 'max:255'], 'password' => ['required', 'string']]);
        $identifier = strtolower(trim($data['identifier']));
        $key = 'login:'.$identifier.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['identifier' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $column = str_contains($identifier, '@') ? 'email' : 'mobile';

        if (! Auth::attempt([$column => $identifier, 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['identifier' => 'These details do not match our records.']);
        }

        RateLimiter::clear($key);

        return $this->enter($request);
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $mobile = $request->validate(['mobile' => ['required', 'regex:/^[6-9]\d{9}$/']], ['mobile.regex' => 'Enter a valid 10 digit mobile number.'])['mobile'];
        $user = User::where('mobile', $mobile)->first();

        $this->otp->send($mobile, OtpPurpose::Login, $user?->id, deliver: (bool) $user);
        $request->session()->put('login_mobile', $mobile);

        return to_route('login')->with('status', 'If this number is registered, an OTP has been sent to it.');
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];
        $mobile = $request->session()->get('login_mobile') ?? abort(419);
        $user = User::where('mobile', $mobile)->first();

        if (! $this->otp->verify($mobile, OtpPurpose::Login, $code) || ! $user) {
            throw ValidationException::withMessages(['code' => 'Incorrect or expired OTP.']);
        }

        Auth::login($user);

        return $this->enter($request);
    }

    public function changeNumber(Request $request): RedirectResponse
    {
        $request->session()->forget('login_mobile');

        return to_route('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->forget('login_mobile');
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => date('Y-m-d H:i:s')])->save();

        return redirect()->intended(route('dashboard'));
    }
}

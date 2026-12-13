<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Otp\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Forgot password (mobile or email) and forgot user ID (email). */
class ForgotController extends Controller
{
    public function __construct(private OtpService $otp) {}

    public function show(Request $request): Response
    {
        return Inertia::render('Auth/Forgot', [
            'pending' => $request->session()->get('forgot'),
            'found' => $request->session()->get('found'),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:password,userid'], 'identifier' => ['required', 'string', 'max:255']]);
        $identifier = strtolower(trim($data['identifier']));
        $isEmail = (bool) filter_var($identifier, FILTER_VALIDATE_EMAIL);

        if (! $isEmail && ($data['mode'] === 'userid' || ! preg_match('/^[6-9]\d{9}$/', $identifier))) {
            throw ValidationException::withMessages(['identifier' => $data['mode'] === 'userid' ? 'Enter a valid email ID.' : 'Enter your mobile number or email ID.']);
        }

        $user = User::where($isEmail ? 'email' : 'mobile', $identifier)->first();
        $this->otp->send($identifier, OtpPurpose::ForgotPassword, $user?->id, deliver: (bool) $user);
        $request->session()->put('forgot', ['mode' => $data['mode'], 'identifier' => $identifier]);

        return to_route('forgot')->with('status', 'If an account exists, an OTP has been sent.');
    }

    public function reset(Request $request): RedirectResponse
    {
        // Validated before the OTP is checked, so a weak password does not use up the code.
        $data = $request->validate(['code' => ['required', 'digits:6'], 'password' => ['required', 'confirmed', Password::defaults()]]);
        $user = $this->proveOwner($request, 'password', $data['code']);

        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            $user->signOutEverywhere();
        });

        $request->session()->forget('forgot');

        return to_route('login')->with('status', 'Your password has been changed. Please log in.');
    }

    public function userId(Request $request): RedirectResponse
    {
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];
        $user = $this->proveOwner($request, 'userid', $code);

        $request->session()->forget('forgot');

        return to_route('forgot')->with('found', ['mobile' => $user->mobile, 'email' => $user->email]);
    }

    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget('forgot');

        return to_route('forgot');
    }

    private function proveOwner(Request $request, string $mode, string $code): User
    {
        $pending = $request->session()->get('forgot');
        abort_unless($pending && $pending['mode'] === $mode, 419);

        $identifier = $pending['identifier'];
        $user = User::where(str_contains($identifier, '@') ? 'email' : 'mobile', $identifier)->first();

        if (! $this->otp->verify($identifier, OtpPurpose::ForgotPassword, $code) || ! $user) {
            throw ValidationException::withMessages(['code' => 'Incorrect or expired OTP.']);
        }

        return $user;
    }
}

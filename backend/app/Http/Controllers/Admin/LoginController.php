<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Admin/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $key = 'admin-login:'.strtolower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $guard = Auth::guard('admin');
        $admin = Admin::where('email', strtolower($data['email']))->whereNull('disabled_at')->first();

        if (! $admin || ! Hash::check($data['password'], $admin->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['email' => 'Incorrect email or password.']);
        }

        if ($admin->usesTwoFactor()) {
            $code = (string) $request->input('code');

            if ($code === '') {
                throw ValidationException::withMessages(['code' => 'Enter the code from your authenticator app.']);
            }
            // A code is accepted once.
            if (! Totp::verify($admin->two_factor_secret, $code) || ! Cache::add("admin-code:{$admin->id}:{$code}", true, 90)) {
                RateLimiter::hit($key, 900);
                throw ValidationException::withMessages(['code' => 'Incorrect code.']);
            }
        }

        RateLimiter::clear($key);
        $guard->login($admin);
        $request->session()->regenerate();
        Audit::admin($admin, 'admin.login', 'admins', $admin->id);

        return redirect()->intended('/admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }
}

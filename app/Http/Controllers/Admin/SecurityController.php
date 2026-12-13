<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** A staff member's own two-factor login. */
class SecurityController extends Controller
{
    public function show(Request $request): Response
    {
        $admin = $request->user('admin');

        return Inertia::render('Admin/Security', [
            'enabled' => $admin->usesTwoFactor(),
            // Shown only until the first code is confirmed.
            'secret' => $admin->usesTwoFactor() ? null : $admin->two_factor_secret,
            'link' => ! $admin->usesTwoFactor() && $admin->two_factor_secret
                ? 'otpauth://totp/Wheeltrack:'.rawurlencode($admin->email)."?secret={$admin->two_factor_secret}&issuer=Wheeltrack" : null,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_if($admin->usesTwoFactor(), 422);
        $admin->update(['two_factor_secret' => Totp::newSecret()]);

        return back();
    }

    public function confirm(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];

        if (! $admin->two_factor_secret || ! Totp::verify($admin->two_factor_secret, $code)) {
            throw ValidationException::withMessages(['code' => 'That code does not match. Check the time on your phone.']);
        }

        $admin->update(['two_factor_confirmed_at' => date('Y-m-d H:i:s')]);
        Audit::admin($admin, 'admin.two_factor_on', 'admins', $admin->id);

        return back()->with('status', 'Two-factor login is on.');
    }

    public function disable(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $request->validate(['password' => ['required', 'current_password:admin']]);
        $admin->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        Audit::admin($admin, 'admin.two_factor_off', 'admins', $admin->id);

        return back()->with('status', 'Two-factor login is off.');
    }
}

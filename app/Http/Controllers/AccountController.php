<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** A customer's own login details. */
class AccountController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Account', ['account' => ['name' => User::displayName($user->id), 'mobile' => $user->mobile, 'email' => $user->email]]);
    }

    public function password(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $user->signOutEverywhere();
        $request->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** A staff member's own name, email and password. */
class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Admin/Profile', ['profile' => $request->user('admin')->only('name', 'email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admins')->ignore($admin->id)],
            // The email is the login, so changing it needs the password.
            'current_password' => [Rule::requiredIf($request->input('email') !== $admin->email), 'nullable', 'current_password:admin'],
        ]);

        $admin->update(['name' => $data['name'], 'email' => $data['email']]);
        Audit::admin($admin, 'admin.profile_updated', 'admins', $admin->id);

        return back()->with('status', 'Profile saved.');
    }

    public function password(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $request->validate([
            'current_password' => ['required', 'current_password:admin'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        // Other sessions of this login end on their next request (EnsureStaffActive).
        $admin->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->put("admin_password.{$admin->id}", $admin->password);
        $request->session()->regenerate();
        Audit::admin($admin, 'admin.password_changed', 'admins', $admin->id);

        return back()->with('status', 'Password changed.');
    }
}

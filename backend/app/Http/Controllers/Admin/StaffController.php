<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Master;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Wheeltrack's own staff logins. Only an admin manages them. */
class StaffController extends Controller
{
    private const ROLES = ['platform_admin', 'platform_reviewer'];

    public function index(Request $request): Response
    {
        $this->allow($request);

        return Inertia::render('Admin/Staff', [
            'staff' => Admin::orderBy('name')->get()->map(fn (Admin $a) => [
                'id' => $a->id, 'name' => $a->name, 'email' => $a->email, 'role' => Master::name('roles', $a->role_id),
                'twoFactor' => $a->usesTwoFactor(), 'active' => ! $a->disabled_at, 'self' => $a->id === $request->user('admin')->id,
            ]),
            'roles' => array_map(fn ($code) => ['id' => Master::idByCode('roles', $code), 'name' => Master::name('roles', Master::idByCode('roles', $code))], self::ROLES),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->allow($request);
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'role_id' => ['required', Rule::in(array_map(fn ($code) => Master::idByCode('roles', $code), self::ROLES))],
            'password' => ['required', Password::min(12)->letters()->numbers()],
        ]);
        $admin = Admin::create($data);
        Audit::admin($request->user('admin'), 'staff.added', 'admins', $admin->id);

        return back()->with('status', "{$admin->name} added.");
    }

    /** Disable or enable a login; nobody can disable their own. */
    public function toggle(Request $request, Admin $staff): RedirectResponse
    {
        $this->allow($request);
        abort_if($staff->id === $request->user('admin')->id, 422);
        $staff->update(['disabled_at' => $staff->disabled_at ? null : date('Y-m-d H:i:s')]);
        Audit::admin($request->user('admin'), $staff->disabled_at ? 'staff.disabled' : 'staff.enabled', 'admins', $staff->id);

        return back()->with('status', 'Saved.');
    }

    /** For a colleague who lost their phone. */
    public function resetTwoFactor(Request $request, Admin $staff): RedirectResponse
    {
        $this->allow($request);
        $staff->update(['two_factor_secret' => null, 'two_factor_confirmed_at' => null]);
        Audit::admin($request->user('admin'), 'staff.two_factor_reset', 'admins', $staff->id);

        return back()->with('status', 'Two-factor login removed for this person.');
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user('admin')->isPlatformAdmin(), 403);
    }
}

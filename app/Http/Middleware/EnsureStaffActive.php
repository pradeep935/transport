<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A disabled staff login, or a session opened with an old password, stops working at once. */
class EnsureStaffActive
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');
        // The password this session was first seen with, kept per admin.
        $known = $request->session()->get("admin_password.{$admin->id}");

        if ($admin->disabled_at || ($known && $known !== $admin->password)) {
            Auth::guard('admin')->logout();

            return redirect('/admin/login');
        }

        $request->session()->put("admin_password.{$admin->id}", $admin->password);

        return $next($request);
    }
}

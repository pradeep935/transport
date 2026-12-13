<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A disabled staff login stops working at once, not at the next sign in. */
class EnsureStaffActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user('admin')?->disabled_at) {
            Auth::guard('admin')->logout();

            return redirect('/admin/login');
        }

        return $next($request);
    }
}

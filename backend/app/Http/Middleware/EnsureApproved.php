<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Support\Workspace;
use Closure;
use Illuminate\Http\Request;

/** Posting, bidding and running trips wait for Wheeltrack's approval of the account. */
class EnsureApproved
{
    public function handle(Request $request, Closure $next)
    {
        if (! app(Workspace::class)->isApproved()) {
            $suspended = app(Workspace::class)->party->account_status_id === AccountStatus::Suspended->value;

            return back()->with('status', $suspended ? 'Your account is suspended. Contact Wheeltrack support.' : 'Your account is waiting for admin approval.');
        }

        return $next($request);
    }
}

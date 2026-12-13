<?php

namespace App\Http\Middleware;

use App\Support\Workspace;
use Closure;
use Illuminate\Http\Request;

/** Resolves the caller's party once per request; accounts without a profile go to registration. */
class EnsureWorkspace
{
    public function handle(Request $request, Closure $next, ?string $module = null)
    {
        // Once per request, even when the middleware is listed twice; never carried into the next request.
        if (! $request->attributes->has('workspace')) {
            $workspace = Workspace::for($request->user());

            if (! $workspace) {
                return redirect('/dashboard');
            }

            app()->instance(Workspace::class, $workspace);
            $request->attributes->set('workspace', true);
        }

        abort_if($module && ! app(Workspace::class)->can($module), 403);

        return $next($request);
    }
}

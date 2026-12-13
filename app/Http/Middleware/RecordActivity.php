<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Support\Workspace;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Writes down what a customer changed. Only actions that went through are recorded. */
class RecordActivity
{
    /** Route => what to call it. Likes and chat messages are not listed, so they are not recorded. */
    private const ACTIONS = [
        'app/company/profile' => 'Company profile changed',
        'app/company/representatives' => 'Representative added',
        'app/company/representatives/{member}' => 'Representative role or permissions changed',
        'app/company/representatives/{member}/toggle' => 'Representative activated or deactivated',
        'app/company/assignments' => 'Vehicle assignment changed',
        'app/company/documents' => 'Document uploaded',
        'app/loads' => 'Load posted',
        'app/loads/{load}/bid' => 'Bid placed',
        'app/loads/{load}/bids/{bid}/accept' => 'Bid accepted',
        'app/loads/{load}/bids/{bid}/reject' => 'Bid rejected',
        'app/loads/{load}/raise' => 'Load price raised',
        'app/trips/{trip}/vehicle' => 'Trip vehicle assigned',
        'app/trips/{trip}/driver' => 'Trip driver assigned',
        'app/trips/{trip}/consent' => 'Trip consent given',
        'app/trips/{trip}/advance' => 'Advance recorded',
        'app/trips/{trip}/eway' => 'E-way bill recorded',
        'app/trips/{trip}/start' => 'Trip started',
        'app/trips/{trip}/deliver' => 'Trip delivered',
        'app/trips/{trip}/pod' => 'POD uploaded',
        'app/trips/{trip}/pay' => 'Payment recorded',
        'app/trips/{trip}/expenses' => 'Trip expense recorded',
        'app/vehicles' => 'Vehicle added',
        'app/vehicles/{vehicle}/status' => 'Vehicle status changed',
        'app/drivers' => 'Driver added',
        'app/driver-requests/{association}' => 'Driver request answered',
    ];

    /** Route parameter => table, most specific first. */
    private const SUBJECTS = [
        'member' => 'organization_members', 'association' => 'driver_associations', 'trip' => 'trips', 'load' => 'loads', 'vehicle' => 'vehicles',
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $action = self::ACTIONS[$request->route()->uri()] ?? null;

        if ($action && $response->isRedirect() && ! $request->session()->has('errors')) {
            $ws = app(Workspace::class);
            [$table, $id] = $this->subject($request) ?? [$this->table($request->route()->uri()), $ws->party->id];

            AuditLog::record([
                'user_id' => $ws->user->id, 'party_id' => $ws->party->id, 'action' => $action,
                'subject_table' => $table, 'subject_id' => $id, 'ip_address' => $request->ip(),
            ]);
        }

        return $response;
    }

    private function subject(Request $request): ?array
    {
        foreach (self::SUBJECTS as $parameter => $table) {
            if ($value = $request->route($parameter)) {
                return [$table, (int) ($value instanceof Model ? $value->getKey() : $value)];
            }
        }

        return null;
    }

    private function table(string $uri): string
    {
        return match (true) {
            str_contains($uri, 'representatives') => 'organization_members',
            str_contains($uri, 'documents') => 'documents',
            str_contains($uri, 'assignments'), str_contains($uri, 'vehicles') => 'vehicles',
            str_contains($uri, 'drivers') => 'driver_associations',
            str_contains($uri, 'loads') => 'loads',
            default => 'organizations',
        };
    }
}

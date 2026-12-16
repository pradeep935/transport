<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Enums\Language;
use App\Enums\PartyType;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Party;
use App\Models\Post;
use App\Models\ServiceSetting;
use App\Models\Vehicle;
use App\Support\Alerts;
use App\Support\Workspace;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => ['user' => fn () => ($user = $request->user('web'))
                ? $user->only('id', 'mobile', 'email') + ['language' => $user->language_id === Language::Hi->value ? 'hi' : 'en'] : null],
            'admin' => fn () => $request->is('admin', 'admin/*') && ($admin = $request->user('admin'))
                ? ['name' => $admin->name, 'platformAdmin' => $admin->isPlatformAdmin(), 'pending' => $this->pendingWork()] : null,
            // Support number and links, as saved in the admin panel.
            'contact' => fn () => (object) ServiceSetting::contact(),
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
            // The signed-in party, for the workspace menu and header. Set only inside the workspace.
            'ws' => fn () => $request->attributes->has('workspace') ? $this->workspace() : null,
        ];
    }

    /** Counts shown beside the admin menu, keyed by the screen that clears them. */
    private function pendingWork(): array
    {
        return [
            '/admin/accounts' => Party::countsByStatus()[AccountStatus::PendingReview->value] ?? 0,
            '/admin/drivers' => Driver::waitingCount(),
            '/admin/documents' => Document::waitingCount(),
            '/admin/trucks' => Vehicle::pendingApproval()->count(),
            '/admin/reports' => Post::reportedCount(),
        ];
    }

    private function workspace(): array
    {
        $ws = app(Workspace::class);

        return [
            'role' => $ws->role(),
            'company' => $ws->party->display_name,
            'id' => $ws->type === PartyType::OwnerDriver ? $ws->driver->public_code : $ws->party->public_code,
            'person' => $ws->driver?->first_name ?? $ws->party->display_name,
            'approved' => $ws->isApproved(),
            'registering' => $ws->party->account_status_id === AccountStatus::Draft->value,
            'suspended' => $ws->party->account_status_id === AccountStatus::Suspended->value,
            'permissions' => $ws->permissions(),
            'alerts' => Alerts::for($ws),
            'today' => date('Y-m-d'),
        ];
    }
}

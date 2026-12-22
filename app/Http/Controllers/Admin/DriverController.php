<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Driver;
use App\Models\DriverAssociation;
use App\Models\Master;
use App\Models\Verification;
use App\Services\AccountReview;
use App\Support\AdminKyc;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q'));
        $status = (int) $request->query('status');
        $worksWith = in_array($request->query('works'), ['owner', 'company'], true) ? $request->query('works') : '';
        $list = Driver::adminList($search, $status, $worksWith, $this->perPage($request));
        $companies = DriverAssociation::companiesOf($list->pluck('id'));

        $list->through(fn (Driver $d) => [
            'id' => $d->id, 'name' => $d->fullName(), 'code' => $d->public_code, 'mobile' => $d->user?->mobile,
            // An owner driver has an account of their own; others open their transporter's.
            // An owner driver is activated with their account, a company driver on their own page.
            'link' => $d->party_id ? "/admin/accounts/{$d->party_id}" : "/admin/drivers/{$d->id}",
            'status' => Master::name('account_statuses', $d->account_status_id),
            'works' => $d->party_id ? 'Owner driver' : ($companies->get($d->id)?->display_name ?? 'Not linked'),
        ]);

        return Inertia::render('Admin/Drivers', [
            'list' => $list, 'search' => $search, 'status' => $status, 'works' => $worksWith, 'perPage' => $this->perPage($request),
            'statuses' => collect(AccountStatus::cases())->reject(fn ($s) => $s === AccountStatus::Draft)->map(fn ($s) => [$s->value, Master::name('account_statuses', $s->value)])->values(),
        ]);
    }

    public function show(Request $request, Driver $driver): Response|RedirectResponse
    {
        if ($driver->party_id) {
            return redirect("/admin/accounts/{$driver->party_id}");
        }

        $admin = $request->user('admin');
        // Licence numbers are shown in full here, so opening it is recorded.
        Audit::admin($admin, 'driver.viewed', 'drivers', $driver->id);
        $status = AccountStatus::from($driver->account_status_id);
        $decisions = array_keys(array_filter($this->decisions($status), fn ($to, $key) => in_array($to, AccountReview::allowedForDriver($status), true)
            && ($key !== 'suspend' && $key !== 'restore' || $admin->isPlatformAdmin()), ARRAY_FILTER_USE_BOTH));

        return Inertia::render('Admin/Driver', [
            'driver' => [
                'id' => $driver->id, 'name' => $driver->fullName(), 'code' => $driver->public_code, 'mobile' => $driver->user->mobile,
                'company' => DriverAssociation::companiesOf([$driver->id])->first()?->display_name, 'status' => Master::name('account_statuses', $status->value),
            ],
            'block' => AdminKyc::driverBlock($driver),
            'documents' => AdminKyc::documents(Document::forReview('user_id', $driver->user_id)),
            'checks' => AdminKyc::checks(Verification::forReview(null, [$driver->user_id])),
            'decisions' => $decisions,
        ]);
    }

    public function decide(Request $request, Driver $driver): RedirectResponse
    {
        abort_if($driver->party_id !== null, 404);
        $admin = $request->user('admin');
        $status = AccountStatus::from($driver->account_status_id);
        $decisions = $this->decisions($status);
        $data = $request->validate([
            'decision' => ['required', 'in:'.implode(',', array_keys($decisions))],
            'remarks' => ['nullable', 'required_if:decision,reject,suspend', 'string', 'max:1000'],
        ], ['remarks.required_if' => 'Write the reason.']);
        abort_if(in_array($data['decision'], ['suspend', 'restore'], true) && ! $admin->isPlatformAdmin(), 403);
        // "Activate" must not quietly lift a suspension.
        abort_if(($data['decision'] === 'restore') !== ($status === AccountStatus::Suspended), 422);

        AccountReview::decideDriver($driver, $decisions[$data['decision']], $admin->id);
        Audit::admin($admin, "driver.{$data['decision']}", 'drivers', $driver->id, null, array_filter(['remarks' => $data['remarks'] ?? null]));

        return back()->with('status', 'Saved.');
    }

    /** @return array<string, AccountStatus> */
    private function decisions(AccountStatus $from): array
    {
        $decisions = ['approve' => AccountStatus::Approved, 'reject' => AccountStatus::Rejected, 'suspend' => AccountStatus::Suspended, 'restore' => AccountStatus::Approved];

        if ($from === AccountStatus::Suspended) {
            unset($decisions['approve']);
        } else {
            unset($decisions['restore']);
        }

        return $decisions;
    }
}

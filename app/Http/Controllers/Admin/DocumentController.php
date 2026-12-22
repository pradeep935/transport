<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DriverLicence;
use App\Models\Master;
use App\Models\Verification;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Every paper and KYC number of every profile, checked one by one. */
class DocumentController extends Controller
{
    private const STATES = ['waiting' => 'To check', 'verified' => 'Verified', 'rejected' => 'Rejected', 'expired' => 'Expired', 'all' => 'All'];

    public function index(Request $request): Response
    {
        $state = array_key_exists((string) $request->query('state'), self::STATES) ? (string) $request->query('state') : 'waiting';
        $search = trim((string) $request->query('q'));
        $partyType = (int) $request->query('party_type');
        $documentType = (int) $request->query('document_type');
        $perPage = $this->perPage($request);
        $list = Document::adminList($state, $search, $partyType, $documentType, $perPage);

        $list->through(function (Document $d) {
            $person = trim("{$d->first_name} {$d->last_name}");

            return [
                'id' => $d->id, 'type' => $d->name, 'file' => $d->original_name, 'number' => $d->number, 'version' => $d->version,
                'validUpto' => $d->valid_upto ? date('d M Y', strtotime($d->valid_upto)) : null,
                'expired' => $d->valid_upto && $d->valid_upto < date('Y-m-d'),
                'status' => Master::name('verification_statuses', $d->verification_status_id), 'reason' => $d->rejection_reason,
                'owner' => $d->display_name ?? $d->vehicle_owner ?? ($person ?: 'Company driver'),
                'account' => implode(' · ', array_filter([$d->public_code ?? $d->vehicle_owner_code, Master::name('party_types', $d->party_type_id ?? $d->vehicle_owner_type)])) ?: 'Company driver',
                'about' => $d->registration_number ? "Truck {$d->registration_number}" : ($d->driver_id && ! $d->party_id ? "Driver {$person}" : 'Company paper'),
                'aboutKind' => $d->registration_number ? 'truck' : ($d->driver_id && ! $d->party_id ? 'driver' : 'company'),
                'link' => ($d->party_id ?? $d->owner_party_id) ? '/admin/accounts/'.($d->party_id ?? $d->owner_party_id) : ($d->driver_id ? "/admin/drivers/{$d->driver_id}" : null),
            ];
        });

        return Inertia::render('Admin/Documents', ['list' => $list, 'state' => $state, 'search' => $search, 'states' => self::STATES,
            'partyType' => $partyType, 'partyTypes' => Master::options('party_types'),
            'documentType' => $documentType, 'documentTypes' => Master::options('document_types'), 'perPage' => $perPage,
        ]);
    }

    public function show(Request $request, Document $document): StreamedResponse
    {
        Audit::admin($request->user('admin'), 'document.viewed', 'documents', $document->id, $document->party_id);

        // Only JPG, PNG and PDF are accepted on upload; the browser must not guess anything else.
        return Storage::disk('local')->response($document->storage_key, $document->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function decide(Request $request, Document $document): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $this->decision($request);
        abort_if($document->trip_id !== null, 404);

        $document->judge((bool) $data['verify'], $data['reason'] ?? null, $admin->id);
        Audit::admin($admin, $data['verify'] ? 'document.verified' : 'document.rejected', 'documents', $document->id, $document->party_id, array_filter(['reason' => $data['reason'] ?? null]));

        return back()->with('status', $data['verify'] ? 'Document verified.' : 'Document rejected.');
    }

    public function decideVerification(Request $request, Verification $verification): RedirectResponse
    {
        $admin = $request->user('admin');
        $data = $this->decision($request);
        $verify = (bool) $data['verify'];

        DB::transaction(function () use ($verification, $verify) {
            $verification->judge($verify);

            if ($verification->isDrivingLicence()) {
                DriverLicence::setStatusOfUser($verification->user_id, $verify);
            }
        });
        Audit::admin($admin, $verify ? 'kyc.verified' : 'kyc.failed', 'verifications', $verification->id, $verification->party_id, array_filter(['reason' => $data['reason'] ?? null]));

        return back()->with('status', $verify ? 'KYC check verified.' : 'KYC check marked failed.');
    }

    /** @return array{verify: bool, reason?: string|null} */
    private function decision(Request $request): array
    {
        return $request->validate([
            'verify' => ['required', 'boolean'],
            'reason' => ['nullable', 'required_if_declined:verify', 'string', 'max:255'],
        ], ['reason.required_if_declined' => 'Write the reason for rejecting.']);
    }
}

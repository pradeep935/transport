<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Models\Document;
use App\Models\Driver;
use App\Models\Master;
use App\Services\DocumentReupload;
use App\Support\Files;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** A driver's own papers, and sending a new copy of one that was rejected or has expired. */
class MyDocumentController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if (! $driver = $this->driver($request)) {
            return redirect('/dashboard');
        }

        $open = $this->canSend($driver);

        return Inertia::render('MyDocuments', [
            'documents' => Document::ofDriver($driver)->map(fn (Document $d) => [
                'id' => $d->id, 'type' => $d->name, 'owner' => $d->registration_number, 'file' => $d->original_name,
                'validUpto' => $d->valid_upto ? date('d M Y', strtotime($d->valid_upto)) : null,
                'expired' => $d->valid_upto && $d->valid_upto < date('Y-m-d'),
                'status' => Master::name('verification_statuses', $d->verification_status_id), 'reason' => $d->rejection_reason,
                'hasExpiry' => (bool) $d->has_expiry, 'canSend' => $open && $d->needsNewCopy(),
            ]),
            'useRegistration' => ! $open,
            'today' => date('Y-m-d'),
        ]);
    }

    public function store(Request $request, Document $document, DocumentReupload $reupload): RedirectResponse
    {
        $driver = $this->driver($request);
        abort_unless($driver && $document->belongsToDriver($driver), 403);
        abort_unless($this->canSend($driver) && $document->needsNewCopy(), 422);

        // An expired paper is only renewed by a later date.
        $expired = $document->valid_upto && $document->valid_upto < date('Y-m-d');
        $data = $request->validate([
            'file' => ['required', ...Files::RULES],
            'valid_upto' => [$expired ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
        ], ['valid_upto.required' => 'Enter the new valid upto date.']);

        $reupload->replace($driver, $document, $request->file('file'), $data['valid_upto'] ?? null);

        return back()->with('status', 'Document uploaded. Wheeltrack will review it.');
    }

    private function driver(Request $request): ?Driver
    {
        return Driver::where('user_id', $request->user()->id)->first();
    }

    /** While an owner driver's application is sent back or unfinished, the registration form is the way. */
    private function canSend(Driver $driver): bool
    {
        $status = $driver->party?->account_status_id;

        return $status === null || in_array(AccountStatus::from($status), [AccountStatus::PendingReview, AccountStatus::Approved, AccountStatus::Suspended], true);
    }
}

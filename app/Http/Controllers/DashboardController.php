<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\Language;
use App\Enums\PartyType;
use App\Models\Driver;
use App\Models\OnboardingDraft;
use App\Support\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** The account's language, so that another device starts in the same one. */
    public function language(Request $request): RedirectResponse
    {
        $data = $request->validate(['language' => ['required', 'in:en,hi']]);
        $request->user()->update(['language_id' => ($data['language'] === 'hi' ? Language::Hi : Language::En)->value]);

        return back();
    }

    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $workspace = Workspace::for($user);

        // Approved accounts, ones waiting for review (they can look around), and ones that never went through registration here, go to their workspace.
        $draft = OnboardingDraft::where('user_id', $user->id)->first();
        $underReview = $draft?->submitted_at && $workspace?->party->account_status_id === AccountStatus::PendingReview->value;

        if ($workspace && ($workspace->isApproved() || ! $draft || $underReview)) {
            return redirect($workspace->type === PartyType::OwnerDriver ? '/app/dashboard' : '/app/home');
        }

        // A driver employed by a transporter has their own page once their details are in.
        $driver = Driver::where('user_id', $user->id)->whereNull('party_id')->first();
        if (! $workspace && $driver) {
            return redirect('/driver');
        }

        return $user->signup_type_id ? redirect('/onboarding') : Inertia::render('Dashboard');
    }
}

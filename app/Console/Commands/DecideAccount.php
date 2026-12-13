<?php

namespace App\Console\Commands;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Onboarding\Onboarding;
use App\Services\AccountReview;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/** The same decisions as the admin panel, from the command line. */
class DecideAccount extends Command
{
    protected $signature = 'account:decide {mobile} {decision : approve, info or reject} {--remarks=}';

    protected $description = 'Approve, reject or ask for more information on a submitted registration';

    public function handle(): int
    {
        $status = ['approve' => AccountStatus::Approved, 'info' => AccountStatus::InfoRequired, 'reject' => AccountStatus::Rejected][$this->argument('decision')] ?? null;
        $user = User::where('mobile', $this->argument('mobile'))->first();
        $party = $user?->signup_type_id ? (new Onboarding($user))->party() : null;

        if (! $status || ! $party) {
            $this->error($status ? 'No submitted company or owner driver has this mobile number.' : 'Decision must be approve, info or reject.');

            return self::FAILURE;
        }

        try {
            AccountReview::decide($party, $status, $this->option('remarks'));
        } catch (ValidationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$party->display_name} ({$party->public_code}): {$status->name}");

        return self::SUCCESS;
    }
}

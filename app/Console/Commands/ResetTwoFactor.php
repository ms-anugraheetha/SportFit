<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

/** Last way back in: the only Owner lost both the phone and the backup codes. Needs access to the server. */
class ResetTwoFactor extends Command
{
    protected $signature = 'sportfit:reset-two-factor {email : Login email of the staff member}';

    protected $description = 'Let a staff member connect a new authenticator app at their next login';

    public function handle(TwoFactorService $service): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::whereNotNull('role')->whereRaw('lower(email) = ?', [$email])->first();

        if ($user === null) {
            $this->error('No staff account uses that email.');

            return self::FAILURE;
        }

        $service->reset($user);
        $this->info("Done. {$user->email} logs in with their password and connects an authenticator app again.");

        return self::SUCCESS;
    }
}

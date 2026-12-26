<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates the first Owner on a new environment. The password is typed at the prompt (never passed on the
 * command line or stored in a seeder), and the command refuses to run once an Owner exists.
 */
class CreateOwner extends Command
{
    protected $signature = 'sportfit:create-owner
                            {email? : Login email for the Owner}
                            {--first-name=Owner : First name shown in the admin}
                            {--last-name=SportFit : Last name shown in the admin}';

    protected $description = 'Create the first Owner account (interactive; refuses if an Owner already exists)';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this interactively: the password is entered at a prompt, never on the command line.');

            return self::FAILURE;
        }

        if (User::where('role', Role::Owner)->exists()) {
            $this->error('An Owner already exists. Sign in and manage accounts from the admin panel instead.');

            return self::FAILURE;
        }

        $email = trim((string) ($this->argument('email') ?: $this->ask('Owner email')));
        $emailCheck = Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:255']]);
        if ($emailCheck->fails()) {
            $this->error($emailCheck->errors()->first('email'));

            return self::FAILURE;
        }
        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->error('That email is already used by another account. Choose a different one.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password');
        $passwordCheck = Validator::make(['password' => $password], ['password' => ['required', PasswordRules::staff()]], PasswordRules::messages());
        if ($passwordCheck->fails()) {
            $this->error($passwordCheck->errors()->first('password'));

            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Confirm password')) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $user = new User([
            'first_name' => (string) $this->option('first-name'),
            'last_name' => (string) $this->option('last-name'),
            'email' => $email,
            'password' => $password,   // hashed by the model cast
            'status' => 'active',
        ]);
        $user->forceFill(['role' => Role::Owner, 'email_verified_at' => now()])->save();

        $this->info("Owner created: {$email}");

        return self::SUCCESS;
    }
}

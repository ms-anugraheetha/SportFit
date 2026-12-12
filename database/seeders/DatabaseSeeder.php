<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Local development only: an Owner account to sign in to the admin panel.
        if (app()->environment('local')) {
            $owner = User::firstOrNew(['email' => config('sportfit.seed_owner.email')]);
            $owner->forceFill([
                'first_name' => 'Owner',
                'last_name' => 'SportFit',
                'password' => config('sportfit.seed_owner.password'),
                'status' => 'active',
                'role' => Role::Owner,
                'email_verified_at' => now(),
            ])->save();

            $this->call(DemoCatalogueSeeder::class);
        }
    }
}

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
        // Needed everywhere: the starting list of delivery areas (fees are set by the Owner).
        $this->call(KuwaitAreasSeeder::class);

        // The support pages (Delivery, Warranty...) as empty drafts for the Owner to fill in.
        $this->call(PagesSeeder::class);

        // The main categories and the owner's subcategories (Cardio > Treadmills...), with stock photos until replaced.
        $this->call(CategoryTreeSeeder::class);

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

            // The 16 starter cardio and strength products with photos (demo prices, stock and text).
            $this->call(StarterCatalogueSeeder::class);
        }
    }
}

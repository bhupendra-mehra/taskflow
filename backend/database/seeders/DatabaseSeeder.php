<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Application database seeder.
 * Ensures the default/configured administrator account exists and holds active admin privileges.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database idempotently.
     */
    public function run(): void
    {
        $adminEmail = mb_strtolower(trim((string) env('ADMIN_EMAIL', 'test@example.com')));
        $adminName = trim((string) env('ADMIN_NAME', 'Admin User'));
        $adminPassword = (string) env('ADMIN_PASSWORD', 'password');

        $admin = User::where('email', $adminEmail)->first();

        if (! $admin) {
            $admin = new User([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => $adminPassword,
            ]);
            $admin->email_verified_at = now();
        }

        $admin->role = User::ROLE_ADMIN;
        $admin->is_active = true;
        $admin->save();
    }
}

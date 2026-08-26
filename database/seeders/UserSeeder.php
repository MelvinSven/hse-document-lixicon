<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * One account per department, plus a dedicated `admin` account.
     *
     * HRD reaches every SOP (PRs/user-roles.md: "Universal access to all SOPs,
     * as currently configured") but administers nothing — accounts, the grant
     * matrix and the activity log belong to `admin` alone, split out on
     * 2026-08-24. SPEC.md Q10's single shared password is superseded.
     *
     * updateOrCreate, not firstOrCreate: rotating a password in .env must
     * actually take effect when this is re-run. Kept separate from the SOP
     * catalogue so a password change never resurrects deleted documents.
     *
     * Requires RoleSeeder to have run — DatabaseSeeder calls them in order.
     */
    private const ACCOUNTS = [
        ['name' => 'Management', 'username' => 'management', 'role' => 'management'],
        ['name' => 'Commercial', 'username' => 'commercial', 'role' => 'commercial'],
        ['name' => 'Finance', 'username' => 'finance', 'role' => 'finance'],
        ['name' => 'Purchasing', 'username' => 'purchasing', 'role' => 'purchasing'],
        ['name' => 'HRD', 'username' => 'hrd', 'role' => 'hrd'],
        ['name' => 'HSE', 'username' => 'hse', 'role' => 'hse'],
        ['name' => 'Project', 'username' => 'project', 'role' => 'project'],
        ['name' => 'Facility', 'username' => 'facility', 'role' => 'facility'],
    ];

    public function run(): void
    {
        $roles = Role::pluck('id', 'slug');

        if ($roles->isEmpty()) {
            $this->command?->warn('No roles found - run RoleSeeder first.');

            return;
        }

        // Seeded on its own so the Admin keeps a password separate from the
        // shared department one.
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin',
                'password' => Hash::make(env('ADMIN_PASSWORD', 'lixicon2026')),
                'role_id' => $roles['admin'] ?? null,
            ]
        );

        $password = Hash::make(env('DEFAULT_ROLE_PASSWORD', 'lixicon2026'));

        foreach (self::ACCOUNTS as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                [
                    'name' => $account['name'],
                    'password' => $password,
                    'role_id' => $roles[$account['role']] ?? null,
                ]
            );
        }
    }
}

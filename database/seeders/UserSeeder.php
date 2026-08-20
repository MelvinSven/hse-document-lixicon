<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * The shared HR account (SPEC.md Q10).
     *
     * updateOrCreate, not firstOrCreate: rotating HR_PASSWORD in .env must
     * actually take effect when this is re-run. Kept separate from the SOP
     * catalogue so a password change never resurrects deleted documents.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'hr@lixicon.co.id'],
            [
                'name' => 'HR',
                'password' => Hash::make(env('HR_PASSWORD', 'lixicon2026')),
            ]
        );
    }
}

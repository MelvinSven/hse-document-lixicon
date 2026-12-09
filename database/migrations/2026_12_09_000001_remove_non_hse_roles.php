<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * This archive is HSE's (2026-12-09): only Admin, HRD and HSE remain. Grants
 * go with their role (role_sop_access cascades); an account still holding a
 * removed role is kept, roleless (users.role_id nulls on delete), for the
 * Admin to reassign or delete on the Pengguna screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')->whereNotIn('slug', ['admin', 'hrd', 'hse'])->delete();
    }

    public function down(): void
    {
        // Not restored: RoleSeeder no longer knows the removed departments.
    }
};

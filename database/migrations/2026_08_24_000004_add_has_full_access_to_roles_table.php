<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Splits the two things `is_admin` used to mean.
 *
 *   has_full_access — reaches every SOP, form, record and template, and writes
 *                     them, without consulting the grant table.
 *   is_admin        — the above, plus managing accounts, editing the grant
 *                     matrix, and reading the archive-wide activity log.
 *
 * HRD asked for the first without the second (2026-08-24). Existing admin roles
 * are backfilled with both so nobody loses access mid-upgrade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->boolean('has_full_access')->default(false)->after('is_admin');
        });

        DB::table('roles')->where('is_admin', true)->update(['has_full_access' => true]);

        // The reason this column exists. Guarded so a database without the
        // seeded departments is left alone.
        DB::table('roles')->where('slug', 'hrd')->update(['has_full_access' => true]);
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('has_full_access');
        });
    }
};

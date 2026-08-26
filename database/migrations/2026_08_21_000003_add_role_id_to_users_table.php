<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nullable, and a null role is denied everything — the safe default for a
     * column that decides what a user can see.
     *
     * Which is exactly why this migration backfills. The shared HR account
     * predates roles; without the backfill below, running this migration locks
     * the only existing user out of their own archive until a seeder happens to
     * run. The Admin role is created here rather than waiting for RoleSeeder,
     * on the same slug the seeder uses, so re-seeding finds it instead of
     * making a second one.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('email')->constrained()->nullOnDelete();
        });

        $adminId = DB::table('roles')->where('slug', 'admin')->value('id');

        if (! $adminId) {
            $adminId = DB::table('roles')->insertGetId([
                'name' => 'Admin',
                'slug' => 'admin',
                'is_admin' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('users')->whereNull('role_id')->update(['role_id' => $adminId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};

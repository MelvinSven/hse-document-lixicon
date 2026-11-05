<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-role view/create/edit/delete for the video and photo galleries
 * (2026-11-04). Null means "never configured" and answers with the rules that
 * held before this column existed — see Role::mediaAccess() — so no role
 * gains or loses anything on upgrade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('media_access')->nullable()->after('has_full_access');
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('media_access');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retention tracking was specified (SPEC.md Q18) and built, then withdrawn on
 * request. The column goes with it rather than lingering as a dead field that
 * every future reader has to ask about.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->dropColumn('retention_years');
        });
    }

    public function down(): void
    {
        Schema::table('forms', function (Blueprint $table) {
            $table->unsignedSmallInteger('retention_years')->default(5)->after('current_revision');
        });
    }
};

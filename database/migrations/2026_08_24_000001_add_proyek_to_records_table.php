<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('records', function (Blueprint $table) {
            // Which project the filled form belongs to. Nullable: records filed
            // before this column existed have no project to backfill.
            $table->string('proyek')->nullable()->after('template_revision');
        });
    }

    public function down(): void
    {
        Schema::table('records', function (Blueprint $table) {
            $table->dropColumn('proyek');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The other company's logo, printed in the right-hand box of the TBM header
 * (the box the Excel form leaves blank). One optional image per report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbms', function (Blueprint $table) {
            $table->string('partner_logo_path')->nullable()->after('manpower');
            $table->string('partner_logo_mime')->nullable()->after('partner_logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('tbms', function (Blueprint $table) {
            $table->dropColumn(['partner_logo_path', 'partner_logo_mime']);
        });
    }
};

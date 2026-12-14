<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A template carries the partner logo and documentation photos too
 * (2026-12-14). They are the template's own copies under
 * tbm-templates/{id}/ on the private disk, so deleting the report they came
 * from — or a report made from them — never takes the template's files.
 * `photos` is a list of {kategori, file_path, thumbnail_path, original_name,
 * mime_type, file_size}, the tbm_photos columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbm_templates', function (Blueprint $table) {
            $table->string('partner_logo_path')->nullable()->after('data');
            $table->string('partner_logo_mime')->nullable()->after('partner_logo_path');
            $table->json('photos')->nullable()->after('partner_logo_mime');
        });
    }

    public function down(): void
    {
        Schema::table('tbm_templates', function (Blueprint $table) {
            $table->dropColumn(['partner_logo_path', 'partner_logo_mime', 'photos']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->unsignedBigInteger('photo_album_id')->nullable()->change();
            $table->string('title')->nullable();
            $table->date('activity_date')->nullable()->index();
            $table->string('proyek')->nullable();
            $table->text('description')->nullable();
        });

        // Copy metadata only. Photo ids, uploaders and private file paths stay
        // intact, including every image in an album with multiple photos.
        DB::table('photos')->join('photo_albums', 'photos.photo_album_id', '=', 'photo_albums.id')
            ->select('photos.id', 'photo_albums.title', 'photo_albums.activity_date', 'photo_albums.proyek', 'photo_albums.description')
            ->chunkById(200, function ($photos) {
                foreach ($photos as $photo) {
                    DB::table('photos')->where('id', $photo->id)->update([
                        'title' => $photo->title, 'activity_date' => $photo->activity_date,
                        'proyek' => $photo->proyek, 'description' => $photo->description,
                    ]);
                }
            }, 'photos.id', 'id');
    }

    public function down(): void
    {
        // Recreate an album for standalone/independently edited images, so
        // rolling back the schema also preserves new uploads and metadata.
        DB::table('photos')->orderBy('id')->chunkById(200, function ($photos) {
            foreach ($photos as $photo) {
                $album = $photo->photo_album_id
                    ? DB::table('photo_albums')->find($photo->photo_album_id) : null;
                $metadata = [
                    'title' => $photo->title ?? $album?->title ?? $photo->original_name,
                    'activity_date' => $photo->activity_date ?? $album?->activity_date ?? substr($photo->created_at, 0, 10),
                    'proyek' => $photo->proyek, 'description' => $photo->description,
                ];
                if ($album && $metadata === array_intersect_key((array) $album, $metadata)) {
                    continue;
                }
                $albumId = DB::table('photo_albums')->insertGetId($metadata + [
                    'uploaded_by' => $photo->uploaded_by,
                    'created_at' => $photo->created_at, 'updated_at' => $photo->updated_at,
                ]);
                DB::table('photos')->where('id', $photo->id)->update(['photo_album_id' => $albumId]);
            }
        });

        Schema::table('photos', function (Blueprint $table) {
            $table->dropIndex(['activity_date']);
            $table->dropColumn(['title', 'activity_date', 'proyek', 'description']);
            $table->unsignedBigInteger('photo_album_id')->nullable(false)->change();
        });
    }
};

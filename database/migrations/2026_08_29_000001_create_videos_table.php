<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The video gallery: company videos that live on YouTube and are only
     * catalogued here.
     *
     * Nothing is stored on disk, which is what makes this table unlike every
     * other upload in the archive — there is no file_path, no file_size and no
     * mime_type, because the bytes are YouTube's. What is held is the metadata
     * the gallery is read by, plus the eleven-character id the player is built
     * from.
     *
     * The id is kept beside the URL rather than instead of it: the id is what
     * every embed, thumbnail and share link is composed from, and the URL is
     * what the uploader actually typed — worth keeping when a link turns out to
     * be wrong.
     */
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('video_date');
            $table->string('proyek');
            // As pasted. Watch, share, embed and shorts links all parse to the
            // same id, so this is a record of the form it arrived in.
            $table->string('youtube_url');
            // YouTube ids are 11 characters of [A-Za-z0-9_-]; the column is
            // wider than that so a future change of theirs does not need a
            // migration to survive.
            $table->string('youtube_id', 32);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // The gallery's own order: newest first by the date on the video.
            $table->index('video_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};

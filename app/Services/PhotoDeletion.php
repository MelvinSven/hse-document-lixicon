<?php

namespace App\Services;

use App\Models\Photo;
use App\Models\PhotoAlbum;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PhotoDeletion
{
    /** A failed file removal leaves the original readable and its row intact. */
    public function delete(Photo $photo): bool
    {
        return DB::transaction(function () use ($photo) {
            PhotoAlbum::whereKey($photo->photo_album_id)->lockForUpdate()->firstOrFail();
            $photo = Photo::whereKey($photo->id)->lockForUpdate()->first();
            if (! $photo) {
                return true;
            }

            $disk = Storage::disk('local');
            // A missing preview falls back to the original. Remove it first,
            // so a preview deletion failure cannot strand an unreadable row.
            if ($photo->thumbnail_path && ! $disk->delete($photo->thumbnail_path)) {
                return false;
            }
            if (! $disk->delete($photo->file_path)) {
                return false;
            }
            $photo->delete();

            return true;
        });
    }
}

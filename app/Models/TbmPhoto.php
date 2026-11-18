<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A documentation photo on a TBM. Kept apart from the gallery's `photos`. */
class TbmPhoto extends Model
{
    protected $fillable = [
        'tbm_id', 'kategori', 'original_name', 'file_path', 'thumbnail_path',
        'file_size', 'mime_type', 'uploaded_by',
    ];

    public function tbm(): BelongsTo
    {
        return $this->belongsTo(Tbm::class);
    }

    /**
     * Preview first, then original, then the row — the order PhotoDeletion
     * uses, so a failed removal never strands a row without its file.
     */
    public function deleteWithFiles(): bool
    {
        $disk = Storage::disk('local');
        if ($this->thumbnail_path && ! $disk->delete($this->thumbnail_path)) {
            return false;
        }
        if (! $disk->delete($this->file_path)) {
            return false;
        }

        return (bool) $this->delete();
    }
}

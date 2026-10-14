<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = [
        'photo_album_id', 'upload_key', 'original_name', 'file_path',
        'thumbnail_path', 'file_size', 'mime_type', 'uploaded_by',
        'title', 'activity_date', 'proyek', 'description',
    ];

    protected function casts(): array
    {
        return ['activity_date' => 'date'];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(PhotoAlbum::class, 'photo_album_id');
    }
}

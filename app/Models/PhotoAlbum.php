<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PhotoAlbum extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'activity_date', 'proyek', 'description', 'uploaded_by'];

    protected function casts(): array
    {
        return ['activity_date' => 'date'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('id');
    }

    public function coverPhoto(): HasOne
    {
        return $this->hasOne(Photo::class)->oldestOfMany();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

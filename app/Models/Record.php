<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Record extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
        'title',
        'record_date',
        'template_revision',
        'proyek',
        'file_path',
        'original_filename',
        'file_size',
        'mime_type',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'file_size' => 'integer',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Records reachable through this user's granted SOPs. See Sop::scopeVisibleTo. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->hasFullAccess()) {
            return $query;
        }

        $codes = $user?->accessibleSopCodes() ?? [];

        return $query->whereHas('form.sop', fn (Builder $sop) => $sop->whereIn('sop_code', $codes));
    }

    public function humanFileSize(): string
    {
        $bytes = $this->file_size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        return $bytes < 1048576
            ? round($bytes / 1024).' KB'
            : round($bytes / 1048576, 1).' MB';
    }
}

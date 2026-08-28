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

    /**
     * Metadata search over one term. Scans carry no text layer, so nothing here
     * reaches inside the file — SPEC.md §4.
     *
     * The whole term is one nested where, and it has to stay that way: callers
     * put this beside visibleTo(), and a bare ->orWhere('title', …) at the same
     * level as that constraint would hand back every matching record in the
     * archive, whatever role asked.
     *
     * $categoryCodes carries the SOP codes of any role whose name matches the
     * term — the master list's Kategori column made role names searchable, and
     * only an Admin ever passes them in.
     *
     * @param  array<int, string>  $categoryCodes
     */
    public function scopeMatching(Builder $query, string $term, array $categoryCodes = []): Builder
    {
        return $query->where(function (Builder $query) use ($term, $categoryCodes) {
            $query->whereHas('form', fn ($q) => $q->where('form_code', 'like', "%{$term}%")
                ->orWhere('form_name', 'like', "%{$term}%")
                ->orWhereHas('sop', fn ($s) => $s->where('sop_code', 'like', "%{$term}%")
                    ->orWhere('sop_name', 'like', "%{$term}%")))
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('original_filename', 'like', "%{$term}%")
                ->orWhere('template_revision', 'like', "%{$term}%")
                ->orWhere('record_date', 'like', "%{$term}%");

            if ($categoryCodes !== []) {
                $query->orWhereHas('form.sop', fn (Builder $s) => $s->whereIn('sop_code', $categoryCodes));
            }
        });
    }

    public function humanFileSize(): string
    {
        return static::formatBytes((int) $this->file_size);
    }

    /**
     * Shared by the per-file size in a table and the archive-wide total on the
     * dashboard, which is the only caller that ever reaches the GB rung: a
     * single record is capped at 100 MB, the archive is budgeted at 10-50 GB
     * (SPEC.md §5).
     */
    public static function formatBytes(int $bytes): string
    {
        return match (true) {
            $bytes < 1024 => $bytes.' B',
            $bytes < 1048576 => round($bytes / 1024).' KB',
            $bytes < 1073741824 => round($bytes / 1048576, 1).' MB',
            default => round($bytes / 1073741824, 1).' GB',
        };
    }
}

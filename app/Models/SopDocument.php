<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded SOP document: the signed procedure PDF behind a master-list row.
 *
 * Never overwritten, the same way a blank template is not — a new upload is a
 * new row and the most recent one is what the master list offers. What it does
 * *not* do is advance a revision. FormTemplate::nextRevision exists because
 * reissuing a blank is the act of versioning it; an SOP already carries its
 * revision in a column of its own, and reissuing the procedure means filing a
 * second `sops` row, which uniqueness on (sop_code, current_revision) is for.
 * So each upload is stamped with the SOP's revision as it stood, and a
 * re-upload is a correction of the file, not a new edition of the document.
 */
class SopDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'sop_id',
        'revision',
        'file_path',
        'original_filename',
        'file_size',
        'mime_type',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Mirrors FormTemplate::humanFileSize — same columns, same widths. */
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

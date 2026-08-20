<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded blank: the Word or Excel document behind a form. Templates are
 * never overwritten — a new upload is a new row, and the most recent one is
 * what the master list offers for download.
 */
class FormTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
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

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Word or Excel, for a column too narrow to show a mime type. */
    public function kind(): string
    {
        return match (true) {
            str_contains($this->mime_type, 'word'), str_ends_with($this->original_filename, '.docx'), str_ends_with($this->original_filename, '.doc') => 'Word',
            default => 'Excel',
        };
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

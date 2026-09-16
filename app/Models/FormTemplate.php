<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One uploaded blank: the Word or Excel document behind a form. Templates are
 * never overwritten — a new upload is a new row, and the most recent one is
 * what the master list offers for download.
 *
 * Each new row carries the next revision after the one above it (2026-08-24):
 * re-uploading a blank *is* reissuing it, and typing the number by hand was the
 * step that got forgotten.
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

    /**
     * The revision after this one: the trailing number is incremented, keeping
     * whatever prefix and zero padding it came with.
     *
     *   Rev.0 -> Rev.1     Rev.9 -> Rev.10     2024-03 -> 2024-04
     *
     * A revision with no number in it — "Rev.A", or an empty string — is
     * returned untouched. Guessing at a scheme this does not understand would
     * be worse than leaving the number alone, and an upload must never fail
     * over a formatting quirk.
     */
    public static function nextRevision(string $revision): string
    {
        return preg_replace_callback(
            '/(\d+)(\D*)$/',
            fn (array $match) => str_pad(
                (string) ((int) $match[1] + 1),
                strlen($match[1]),
                '0',
                STR_PAD_LEFT
            ).$match[2],
            $revision,
            1
        );
    }

    /**
     * Word, Excel or PDF, for a column too narrow to show a mime type.
     *
     * PDF is tested first and on both signals, because it is the one format
     * here that is also a record's format: getting it wrong would label a blank
     * as Excel purely by falling through, which is what the default arm does
     * for anything it does not recognise.
     */
    public function kind(): string
    {
        return match (true) {
            str_contains($this->mime_type, 'pdf'), str_ends_with($this->original_filename, '.pdf') => 'PDF',
            str_contains($this->mime_type, 'word'), str_ends_with($this->original_filename, '.docx'), str_ends_with($this->original_filename, '.doc') => 'Word',
            default => 'Excel',
        };
    }

    /**
     * Whether the browser can render this blank in place, which is PDF and
     * nothing else. Word and Excel land in the downloads folder however they
     * are served, so `templates.view` refuses them and the Lihat control is
     * only drawn for a blank this returns true for — a Lihat that downloads is
     * a mislabelled Unduh.
     *
     * Reads kind() rather than the mime type directly so one definition decides
     * what a blank is, and the column that names the format and the control
     * that opens it cannot disagree.
     */
    public function isPdf(): bool
    {
        return $this->kind() === 'PDF';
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

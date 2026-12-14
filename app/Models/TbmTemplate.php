<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A saved starting point for a TBM report, shared by every account posted to
 * the same project. `data` is a subset of Tbm's attributes — header, Nomor
 * TBM, materi, manpower — never the date. Since 2026-12-14 it also holds its
 * own copy of the partner logo and the documentation photos; `photos` is a
 * list of tbm_photos-shaped entries, addressed by their position.
 */
class TbmTemplate extends Model
{
    /** The Tbm attributes a template carries. */
    public const FIELDS = ['nomor_dokumen', 'nomor_tbm', 'proyek', 'lokasi', 'cuaca', 'materi', 'manpower'];

    protected $fillable = ['project_id', 'name', 'data', 'partner_logo_path', 'partner_logo_mime', 'photos', 'created_by'];

    protected function casts(): array
    {
        return ['data' => 'array', 'photos' => 'array'];
    }

    /** One of $user's project's templates, or 404 — the client names the id. */
    public static function ownedBy(User $user, mixed $id): self
    {
        return static::where('project_id', $user->project_id)->findOrFail($id);
    }

    /** @return array{kategori: string, file_path: string, thumbnail_path: ?string, original_name: string, mime_type: string, file_size: int} */
    public function photo(int $index): array
    {
        abort_unless(isset($this->photos[$index]), 404);

        return $this->photos[$index];
    }

    /**
     * Copies a private-disk file under $dir. Null when there is nothing to
     * copy (no path, or the file is gone), which a thumbnail may be.
     */
    public static function copyFile(?string $from, string $dir): ?string
    {
        $disk = Storage::disk('local');
        if (! $from || ! $disk->exists($from)) {
            return null;
        }
        $to = $dir.'/'.Str::random(40).'.'.pathinfo($from, PATHINFO_EXTENSION);
        abort_unless($disk->copy($from, $to), 500, 'Berkas gagal disalin. Silakan coba lagi.');

        return $to;
    }

    /** @return array<int, string> every file the template holds */
    public function filePaths(): array
    {
        return array_values(array_filter([
            $this->partner_logo_path,
            ...collect($this->photos ?? [])->flatMap(fn (array $photo) => [$photo['file_path'], $photo['thumbnail_path']]),
        ]));
    }

    /** Files first, then the row: a failed file removal keeps the row, as TbmPhoto does. */
    public function deleteWithFiles(): bool
    {
        return Storage::disk('local')->delete($this->filePaths()) && $this->delete();
    }
}

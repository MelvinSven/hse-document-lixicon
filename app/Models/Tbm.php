<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Toolbox Meeting Report (F-COMM-01.03), filled in on screen.
 *
 * `manpower` is a list of groups, each `{name, rows: [{jabatan, jumlah}]}`.
 * Totals are always computed from the rows, never stored, so they cannot
 * disagree with them.
 */
class Tbm extends Model
{
    protected $fillable = [
        'nomor_dokumen', 'nomor_tbm', 'proyek', 'tanggal', 'lokasi', 'cuaca',
        'materi', 'manpower', 'partner_logo_path', 'partner_logo_mime', 'created_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'materi' => 'array', 'manpower' => 'array'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(TbmPhoto::class)->orderBy('id');
    }

    /** @param  array{rows: array<int, array{jumlah: int}>}  $group */
    public static function groupTotal(array $group): int
    {
        return (int) array_sum(array_column($group['rows'], 'jumlah'));
    }

    public function totalManpower(): int
    {
        return (int) array_sum(array_map(self::groupTotal(...), $this->manpower));
    }
}

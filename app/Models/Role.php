<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A department. Every user belongs to one, and the role — not the user —
 * carries the SOP grants, so moving somebody between departments changes what
 * they can reach without touching a single permission row.
 */
class Role extends Model
{
    use HasFactory;

    /** Every gallery ability a role can be granted, as gate names. */
    public const MEDIA_ABILITIES = [
        'video.view', 'video.create', 'video.edit', 'video.delete',
        'photo.view', 'photo.create', 'photo.edit', 'photo.delete',
    ];

    protected $fillable = ['name', 'slug', 'is_admin', 'has_full_access', 'media_access', 'can_tbm'];

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'has_full_access' => 'boolean',
            'media_access' => 'array',
            'can_tbm' => 'boolean',
        ];
    }

    public function sopAccess(): HasMany
    {
        return $this->hasMany(RoleSopAccess::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * The SOP codes this role may reach. Meaningless for a role with full
     * access, which bypasses the grant table entirely — see the Gate::before in
     * AppServiceProvider.
     *
     * Queried fresh rather than cached on the instance. Grants change mid-request
     * — SopController grants the creator's role a new code, and cascades one on
     * rename — and a cached list would answer the next check with what was true
     * before the write. At nine roles and a couple of dozen codes, the query is
     * not worth being wrong about.
     *
     * @return array<int, string>
     */
    public function sopCodes(): array
    {
        return $this->sopAccess()->pluck('sop_code')->all();
    }

    /** Replace this role's grants wholesale, as the role editor posts them. */
    public function syncSopCodes(array $codes): void
    {
        $codes = array_values(array_unique(array_filter($codes)));

        $this->sopAccess()->whereNotIn('sop_code', $codes ?: [''])->delete();

        foreach ($codes as $code) {
            $this->sopAccess()->firstOrCreate(['sop_code' => $code]);
        }
    }

    /**
     * The gallery abilities this role holds. Admin holds all of them, always.
     * A role whose column was never set answers with the pre-2026-11-04 rules:
     * everyone watches and views, full access manages photos, nobody else
     * files a video.
     *
     * @return array<int, string>
     */
    public function mediaAccess(): array
    {
        if ($this->is_admin) {
            return self::MEDIA_ABILITIES;
        }

        return $this->media_access ?? array_merge(
            ['video.view', 'photo.view'],
            $this->has_full_access ? ['photo.create', 'photo.edit', 'photo.delete'] : [],
        );
    }
}

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'role_id',
        'project_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** The project an HSE account is posted to; null when unassigned. */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Manages accounts, edits the grant matrix, reads the activity log. The
     * document-level counterpart is hasFullAccess() — an Admin has both, a role
     * such as HRD has only the second (2026-08-24).
     */
    public function isAdmin(): bool
    {
        return (bool) $this->role?->is_admin;
    }

    /**
     * Reaches every SOP, form, record and template without a grant, and writes
     * them. Admin implies this, so the flag never has to be set on both.
     */
    public function hasFullAccess(): bool
    {
        return (bool) ($this->role?->is_admin || $this->role?->has_full_access);
    }

    /**
     * The SOP codes this user may reach.
     *
     * Empty for a full-access role — they never consult this list, they bypass
     * it. Also empty for a user with no role at all, which denies everything: a
     * nullable role_id has to fail closed.
     *
     * @return array<int, string>
     */
    public function accessibleSopCodes(): array
    {
        return $this->role?->sopCodes() ?? [];
    }

    public function canAccessSopCode(?string $code): bool
    {
        if ($this->hasFullAccess()) {
            return true;
        }

        return $code !== null && in_array($code, $this->accessibleSopCodes(), true);
    }
}

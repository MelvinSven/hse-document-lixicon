<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sop extends Model
{
    use HasFactory;

    protected $fillable = ['sop_code', 'current_revision', 'sop_name'];

    /**
     * How the controlled document names itself, and the only way to tell two
     * revisions of one SOP apart in a breadcrumb or a search result.
     */
    public function codeWithRevision(): string
    {
        return $this->sop_code.'/'.$this->current_revision;
    }

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    /** Newest first: the history of this SOP's uploaded procedure document. */
    public function documents(): HasMany
    {
        return $this->hasMany(SopDocument::class)->latest('id');
    }

    /** The document offered for download — the most recent upload. */
    public function currentDocument(): HasOne
    {
        return $this->hasOne(SopDocument::class)->latestOfMany();
    }

    public function records(): HasManyThrough
    {
        return $this->hasManyThrough(Record::class, Form::class);
    }

    /**
     * Narrow a listing to the SOPs this user's role was granted. An admin sees
     * the whole master list; a user with no role sees nothing, which is what a
     * nullable users.role_id has to mean.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->hasFullAccess()) {
            return $query;
        }

        return $query->whereIn('sop_code', $user?->accessibleSopCodes() ?? []);
    }
}

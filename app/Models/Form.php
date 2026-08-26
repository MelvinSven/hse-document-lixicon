<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Form extends Model
{
    use HasFactory;

    protected $fillable = [
        'sop_id',
        'form_code',
        'form_name',
        'current_revision',
    ];

    /**
     * How the blank names itself, and the only way to tell two revisions of one
     * form apart in a picker or a breadcrumb. Mirrors Sop::codeWithRevision.
     */
    public function codeWithRevision(): string
    {
        return $this->form_code.'/'.$this->current_revision;
    }

    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
    }

    /** Forms hanging off this user's granted SOPs. See Sop::scopeVisibleTo. */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user?->hasFullAccess()) {
            return $query;
        }

        $codes = $user?->accessibleSopCodes() ?? [];

        return $query->whereHas('sop', fn (Builder $sop) => $sop->whereIn('sop_code', $codes));
    }

    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }

    /** Newest blank first: the history of this form's printable document. */
    public function templates(): HasMany
    {
        return $this->hasMany(FormTemplate::class)->latest('id');
    }

    /** The blank offered for download — the most recent upload. */
    public function currentTemplate(): HasOne
    {
        return $this->hasOne(FormTemplate::class)->latestOfMany();
    }

    /**
     * What the next uploaded blank will be stamped with: one past the newest
     * blank on file, or the form's own revision if this is the first.
     *
     * Deliberately does not touch $this->current_revision. A form code is unique
     * per (SOP, revision), so moving the form itself could collide with a sister
     * row the archive holds on purpose — reissuing a blank versions the blank,
     * not the register entry.
     */
    public function nextTemplateRevision(): string
    {
        $latest = $this->templates()->first();

        return $latest
            ? FormTemplate::nextRevision($latest->revision)
            : $this->current_revision;
    }
}

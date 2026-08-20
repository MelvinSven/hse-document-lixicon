<?php

namespace App\Models;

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

    public function sop(): BelongsTo
    {
        return $this->belongsTo(Sop::class);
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
}

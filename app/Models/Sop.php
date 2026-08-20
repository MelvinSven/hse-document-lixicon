<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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

    public function records(): HasManyThrough
    {
        return $this->hasManyThrough(Record::class, Form::class);
    }
}

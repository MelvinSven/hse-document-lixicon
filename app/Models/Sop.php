<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Sop extends Model
{
    use HasFactory;

    protected $fillable = ['sop_code', 'sop_name'];

    public function forms(): HasMany
    {
        return $this->hasMany(Form::class);
    }

    public function records(): HasManyThrough
    {
        return $this->hasManyThrough(Record::class, Form::class);
    }
}

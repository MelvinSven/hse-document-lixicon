<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One grant: this role may reach every revision of this SOP code.
 */
class RoleSopAccess extends Model
{
    protected $table = 'role_sop_access';

    protected $fillable = ['role_id', 'sop_code'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}

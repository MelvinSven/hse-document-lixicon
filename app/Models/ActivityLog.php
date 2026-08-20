<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'description'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Upload and edit events only. Deletions are not logged — see SPEC.md §8,
     * where that exposure is recorded as a deliberate decision.
     */
    public static function record(string $action, Model $subject, string $description): void
    {
        static::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => class_basename($subject),
            'subject_id' => $subject->getKey(),
            'description' => $description,
        ]);
    }
}

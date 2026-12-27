<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A household reports a helper, or a helper reports a household that called her.
 */
#[Fillable(['user_id', 'reported_id', 'reason', 'details'])]
class Report extends Model
{
    public const REASONS = [
        'money' => 'Asked for money',
        'fake' => 'False information',
        'abuse' => 'Rude, threats or abuse',
        'other' => 'Something else',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reported(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_id');
    }
}

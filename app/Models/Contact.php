<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A household opened a helper's number. Kept so the helper knows who may call,
 * and so the admin can trace contacts if something goes wrong.
 */
#[Fillable(['helper_id', 'user_id'])]
class Contact extends Model
{
    /**
     * New numbers a household may open in one day, so nobody copies the whole list.
     */
    public const DAILY_LIMIT = 20;

    /** @return BelongsTo<Helper, $this> */
    public function helper(): BelongsTo
    {
        return $this->belongsTo(Helper::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'user_id'])]
class KitchenDocumentation extends Model
{
    public const TYPE_WASHING = 'washing';

    public const TYPE_COOKING = 'cooking';

    public function photos(): HasMany
    {
        return $this->hasMany(KitchenDocumentationPhoto::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

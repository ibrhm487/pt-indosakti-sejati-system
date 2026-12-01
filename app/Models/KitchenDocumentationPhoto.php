<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kitchen_documentation_id', 'path', 'caption', 'mime', 'size', 'original_name',
])]
class KitchenDocumentationPhoto extends Model
{
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function documentation(): BelongsTo
    {
        return $this->belongsTo(KitchenDocumentation::class, 'kitchen_documentation_id');
    }
}

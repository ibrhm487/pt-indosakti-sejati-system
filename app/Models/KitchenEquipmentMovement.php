<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'kitchen_equipment_id', 'equipment_name', 'user_id', 'type',
    'quantity_before', 'quantity_after', 'condition_before', 'condition_after',
    'from_location', 'to_location', 'notes', 'occurred_at',
])]
class KitchenEquipmentMovement extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(KitchenEquipment::class, 'kitchen_equipment_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

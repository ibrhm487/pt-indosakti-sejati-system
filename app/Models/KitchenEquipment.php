<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'quantity', 'condition', 'location'])]
class KitchenEquipment extends Model
{
    protected $table = 'kitchen_equipments';

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function movements(): HasMany
    {
        return $this->hasMany(KitchenEquipmentMovement::class);
    }

    public function latestMovement(): HasOne
    {
        return $this->hasOne(KitchenEquipmentMovement::class)->latestOfMany('occurred_at');
    }
}

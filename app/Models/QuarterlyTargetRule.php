<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuarterlyTargetRule extends Model
{
    protected $fillable = [
        'brand_id',
        'year',
        'name',
        'start_date',
        'end_date',
        'target_shifts',
        'target_cups',
    ];

    protected function casts(): array
    {
        return [
            'brand_id' => 'integer',
            'year' => 'integer',
            'start_date' => 'date:Y-m-d',
            'end_date' => 'date:Y-m-d',
            'target_shifts' => 'integer',
            'target_cups' => 'integer',
        ];
    }
}

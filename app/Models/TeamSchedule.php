<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event_name',
    'brand_id',
    'event_date',
    'start_time',
    'end_time',
    'venue',
    'location',
    'team_number',
    'pic_id',
    'remark',
    'created_by',
])]
class TeamSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'team_number' => 'integer',
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamScheduleMember::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['team_schedule_id', 'personnel_id', 'position', 'assigned_by'])]
class TeamScheduleMember extends Model
{
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(TeamSchedule::class, 'team_schedule_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}

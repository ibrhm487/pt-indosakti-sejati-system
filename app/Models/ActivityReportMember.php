<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['activity_report_id', 'name', 'position'])]
class ActivityReportMember extends Model
{
    public function activityReport(): BelongsTo
    {
        return $this->belongsTo(ActivityReport::class);
    }
}

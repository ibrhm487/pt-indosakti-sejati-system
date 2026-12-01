<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'event_id', 'user_id', 'title', 'body', 'photo_path',
    'sampling_target', 'sampling_actual', 'selling_target', 'selling_actual',
    'booth_package_1', 'booth_package_2', 'booth_package_3',
    'store_package_1', 'store_package_2', 'store_package_3', 'learning',
    'channel', 'consumer_count', 'non_consumer_count', 'switching_target', 'switching_actual',
    'barcode_scans', 'school_student_count', 'school_teacher_count',
    'school_male_student_count', 'school_female_student_count',
    'school_milo_sachet_count', 'school_milo_uht_count',
    'manual_brand', 'manual_venue', 'manual_city', 'manual_variant',
    'manual_activity_date',
    'activity_start_time', 'activity_end_time',
    'school_venues', 'team_members',
])]
class QuickReport extends Model
{
    protected function casts(): array
    {
        return [
            'sampling_target' => 'integer',
            'sampling_actual' => 'integer',
            'selling_target' => 'decimal:2',
            'selling_actual' => 'decimal:2',
            'booth_package_1' => 'integer',
            'booth_package_2' => 'integer',
            'booth_package_3' => 'integer',
            'store_package_1' => 'integer',
            'store_package_2' => 'integer',
            'store_package_3' => 'integer',
            'consumer_count' => 'integer',
            'non_consumer_count' => 'integer',
            'switching_target' => 'integer',
            'switching_actual' => 'integer',
            'barcode_scans' => 'integer',
            'school_student_count' => 'integer',
            'school_teacher_count' => 'integer',
            'school_male_student_count' => 'integer',
            'school_female_student_count' => 'integer',
            'school_milo_sachet_count' => 'integer',
            'school_milo_uht_count' => 'integer',
            'manual_activity_date' => 'date',
            'school_venues' => 'array',
            'team_members' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(QuickReportMedia::class);
    }
}

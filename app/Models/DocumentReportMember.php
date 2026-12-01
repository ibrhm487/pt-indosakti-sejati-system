<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['document_report_id', 'name', 'position'])]
class DocumentReportMember extends Model
{
    public function documentReport(): BelongsTo
    {
        return $this->belongsTo(DocumentReport::class);
    }
}

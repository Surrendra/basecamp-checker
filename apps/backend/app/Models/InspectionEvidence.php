<?php

namespace App\Models;

use Database\Factories\InspectionEvidenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionEvidence extends Model
{
    /** @use HasFactory<InspectionEvidenceFactory> */
    use HasFactory;

    protected $table = 'inspection_evidences';

    protected $fillable = ['waste_inspection_id', 'waste_inspection_detail_id', 'disk', 'path', 'mime_type', 'sha256', 'uploaded_by', 'captured_at'];

    protected function casts(): array
    {
        return [
            'captured_at' => 'datetime',
        ];
    }

    public function wasteInspection(): BelongsTo
    {
        return $this->belongsTo(WasteInspection::class, 'waste_inspection_id');
    }

    public function wasteInspectionDetail(): BelongsTo
    {
        return $this->belongsTo(WasteInspectionDetail::class, 'waste_inspection_detail_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

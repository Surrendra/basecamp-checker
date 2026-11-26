<?php

namespace App\Models;

use Database\Factories\InspectionReconciliationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InspectionReconciliation extends Model
{
    /** @use HasFactory<InspectionReconciliationFactory> */
    use HasFactory;

    protected $table = 'inspection_reconciliations';

    protected $fillable = ['waste_inspection_detail_id', 'status', 'discrepancy_description', 'resolution_notes', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function wasteInspectionDetail(): BelongsTo
    {
        return $this->belongsTo(WasteInspectionDetail::class, 'waste_inspection_detail_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

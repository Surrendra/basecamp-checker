<?php

namespace App\Models;

use Database\Factories\WasteInspectionDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WasteInspectionDetail extends Model
{
    /** @use HasFactory<WasteInspectionDetailFactory> */
    use HasFactory;

    protected $table = 'waste_inspection_details';

    protected $fillable = ['reservation_id', 'waste_inspection_id', 'inspection_item_record_id', 'quantity', 'condition_notes'];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function wasteInspection(): BelongsTo
    {
        return $this->belongsTo(WasteInspection::class, 'waste_inspection_id');
    }

    public function inspectionItemRecord(): BelongsTo
    {
        return $this->belongsTo(InspectionItemRecord::class, 'inspection_item_record_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(InspectionEvidence::class, 'waste_inspection_detail_id');
    }

    public function reconciliations(): HasMany
    {
        return $this->hasMany(InspectionReconciliation::class, 'waste_inspection_detail_id');
    }

    public function reconciliation(): HasOne
    {
        return $this->hasOne(InspectionReconciliation::class, 'waste_inspection_detail_id');
    }
}

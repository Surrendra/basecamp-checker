<?php

namespace App\Models;

use Database\Factories\WasteInspectionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WasteInspection extends Model
{
    /** @use HasFactory<WasteInspectionFactory> */
    use HasFactory;

    protected $table = 'waste_inspections';

    protected $fillable = ['reservation_id', 'reservation_detail_id', 'stage', 'status', 'inspected_by', 'inspected_at', 'notes'];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function inspectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(WasteInspectionDetail::class, 'waste_inspection_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(InspectionEvidence::class, 'waste_inspection_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'waste_inspection_id');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

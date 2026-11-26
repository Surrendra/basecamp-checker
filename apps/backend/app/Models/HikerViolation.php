<?php

namespace App\Models;

use Database\Factories\HikerViolationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HikerViolation extends Model
{
    /** @use HasFactory<HikerViolationFactory> */
    use HasFactory;

    protected $table = 'hiker_violations';

    protected $fillable = ['reservation_id', 'reservation_detail_id', 'violation_type_id', 'waste_inspection_id', 'description', 'status', 'reported_by', 'reported_at', 'verified_by', 'verified_at', 'review_notes'];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'verified_at' => 'datetime',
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

    public function violationType(): BelongsTo
    {
        return $this->belongsTo(ViolationType::class, 'violation_type_id');
    }

    public function wasteInspection(): BelongsTo
    {
        return $this->belongsTo(WasteInspection::class, 'waste_inspection_id');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(HikerSanction::class, 'hiker_violation_id');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

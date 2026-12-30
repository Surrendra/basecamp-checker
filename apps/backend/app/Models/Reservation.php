<?php

namespace App\Models;

use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    protected $table = 'reservations';

    protected $fillable = ['basecamp_id', 'hiking_trail_id', 'booked_by', 'code', 'type', 'party_size', 'status', 'starts_at', 'expected_return_at', 'notes'];

    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'starts_at' => 'datetime',
            'expected_return_at' => 'datetime',
        ];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function hikingTrail(): BelongsTo
    {
        return $this->belongsTo(HikingTrail::class, 'hiking_trail_id');
    }

    public function bookedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ReservationDetail::class, 'reservation_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(ReservationStatusLog::class, 'reservation_id');
    }

    public function regulationAcceptances(): HasMany
    {
        return $this->hasMany(RegulationAcceptance::class, 'reservation_id');
    }

    public function inspectionItemRecords(): HasMany
    {
        return $this->hasMany(InspectionItemRecord::class, 'reservation_id');
    }

    public function wasteInspections(): HasMany
    {
        return $this->hasMany(WasteInspection::class, 'reservation_id');
    }

    public function wasteInspectionDetails(): HasMany
    {
        return $this->hasMany(WasteInspectionDetail::class, 'reservation_id');
    }

    public function sharedItemAssignments(): HasMany
    {
        return $this->hasMany(SharedItemAssignment::class, 'reservation_id');
    }

    public function custodyLogs(): HasMany
    {
        return $this->hasMany(SharedItemCustodyLog::class, 'reservation_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'reservation_id');
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'reservation_id');
    }

    /** People on the trip: the declared head count, never fewer than the recorded participants. */
    public function headcount(): int
    {
        return max((int) $this->party_size, (int) ($this->participants_count ?? $this->participants()->count()));
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

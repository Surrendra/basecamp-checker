<?php

namespace App\Models;

use Database\Factories\ReservationDetailFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReservationDetail extends Model
{
    /** @use HasFactory<ReservationDetailFactory> */
    use HasFactory;

    protected $table = 'reservation_details';

    protected $fillable = ['reservation_id', 'hiker_id', 'attendance_status', 'is_leader', 'expected_return_at', 'self_checkout_requested_at', 'checkout_verified_by', 'checkout_verified_at'];

    protected function casts(): array
    {
        return [
            'is_leader' => 'boolean',
            'expected_return_at' => 'datetime',
            'self_checkout_requested_at' => 'datetime',
            'checkout_verified_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function hiker(): BelongsTo
    {
        return $this->belongsTo(Hiker::class, 'hiker_id');
    }

    public function checkoutVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checkout_verified_by');
    }

    public function checkLogs(): HasMany
    {
        return $this->hasMany(HikerCheckLog::class, 'reservation_detail_id');
    }

    public function regulationAcceptances(): HasMany
    {
        return $this->hasMany(RegulationAcceptance::class, 'reservation_detail_id');
    }

    public function personalItemRecords(): HasMany
    {
        return $this->hasMany(InspectionItemRecord::class, 'reservation_detail_id');
    }

    public function wasteInspections(): HasMany
    {
        return $this->hasMany(WasteInspection::class, 'reservation_detail_id');
    }

    public function sharedItemAssignments(): HasMany
    {
        return $this->hasMany(SharedItemAssignment::class, 'reservation_detail_id');
    }

    public function custodyTransfersOut(): HasMany
    {
        return $this->hasMany(SharedItemCustodyLog::class, 'from_reservation_detail_id');
    }

    public function custodyTransfersIn(): HasMany
    {
        return $this->hasMany(SharedItemCustodyLog::class, 'to_reservation_detail_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'reservation_detail_id');
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(HikerSanction::class, 'reservation_detail_id');
    }

    public function incidentReports(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'reservation_detail_id');
    }

    public function scopeWithAttendanceStatus(Builder $query, string $status): Builder
    {
        return $query->where('attendance_status', $status);
    }
}

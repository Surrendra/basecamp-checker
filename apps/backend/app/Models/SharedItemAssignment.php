<?php

namespace App\Models;

use Database\Factories\SharedItemAssignmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SharedItemAssignment extends Model
{
    /** @use HasFactory<SharedItemAssignmentFactory> */
    use HasFactory;

    protected $table = 'shared_item_assignments';

    protected $fillable = ['reservation_id', 'inspection_item_record_id', 'reservation_detail_id', 'assigned_by', 'assigned_at', 'status', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class, 'reservation_id');
    }

    public function inspectionItemRecord(): BelongsTo
    {
        return $this->belongsTo(InspectionItemRecord::class, 'inspection_item_record_id');
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function custodyLogs(): HasMany
    {
        return $this->hasMany(SharedItemCustodyLog::class, 'shared_item_assignment_id');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

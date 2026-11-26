<?php

namespace App\Models;

use Database\Factories\HikerSanctionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HikerSanction extends Model
{
    /** @use HasFactory<HikerSanctionFactory> */
    use HasFactory;

    protected $table = 'hiker_sanctions';

    protected $fillable = ['hiker_violation_id', 'reservation_detail_id', 'sanction_rule_id', 'rule_snapshot', 'status', 'issued_by', 'issued_at', 'expires_at', 'resolved_at', 'resolved_by', 'resolution_notes'];

    protected function casts(): array
    {
        return [
            'rule_snapshot' => 'array',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function hikerViolation(): BelongsTo
    {
        return $this->belongsTo(HikerViolation::class, 'hiker_violation_id');
    }

    public function reservationDetail(): BelongsTo
    {
        return $this->belongsTo(ReservationDetail::class, 'reservation_detail_id');
    }

    public function sanctionRule(): BelongsTo
    {
        return $this->belongsTo(SanctionRule::class, 'sanction_rule_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

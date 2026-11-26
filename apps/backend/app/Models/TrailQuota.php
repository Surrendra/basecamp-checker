<?php

namespace App\Models;

use Database\Factories\TrailQuotaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrailQuota extends Model
{
    /** @use HasFactory<TrailQuotaFactory> */
    use HasFactory;

    protected $table = 'trail_quotas';

    protected $fillable = ['hiking_trail_id', 'quota_date', 'capacity'];

    protected function casts(): array
    {
        return [
            'quota_date' => 'date',
            'capacity' => 'integer',
        ];
    }

    public function hikingTrail(): BelongsTo
    {
        return $this->belongsTo(HikingTrail::class, 'hiking_trail_id');
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('quota_date', $date);
    }
}

<?php

namespace App\Models;

use Database\Factories\HikingTrailFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HikingTrail extends Model
{
    /** @use HasFactory<HikingTrailFactory> */
    use HasFactory;

    protected $table = 'hiking_trails';

    protected $fillable = ['basecamp_id', 'code', 'name', 'description', 'distance_km', 'status'];

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:3',
        ];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(TrailQuota::class, 'hiking_trail_id');
    }

    public function closures(): HasMany
    {
        return $this->hasMany(TrailClosure::class, 'hiking_trail_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'hiking_trail_id');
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

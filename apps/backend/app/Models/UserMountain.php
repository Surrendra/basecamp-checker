<?php

namespace App\Models;

use Database\Factories\UserMountainFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMountain extends Model
{
    /** @use HasFactory<UserMountainFactory> */
    use HasFactory;

    protected $table = 'user_mountains';

    protected $fillable = ['user_id', 'mountain_id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'assigned_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mountain(): BelongsTo
    {
        return $this->belongsTo(Mountain::class, 'mountain_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeForMountain(Builder $query, int $mountainId): Builder
    {
        return $query->where($this->qualifyColumn('mountain_id'), $mountainId);
    }
}

<?php

namespace App\Models;

use Database\Factories\MountainFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mountain extends Model
{
    /** @use HasFactory<MountainFactory> */
    use HasFactory;

    protected $table = 'mountains';

    protected $fillable = ['code', 'name', 'description', 'elevation_meters', 'status'];

    protected function casts(): array
    {
        return [
            'elevation_meters' => 'decimal:2',
        ];
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(UserMountain::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_mountains')->withTimestamps()
            ->withPivot(['id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active']);
    }

    public function basecamps(): HasMany
    {
        return $this->hasMany(Basecamp::class, 'mountain_id');
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

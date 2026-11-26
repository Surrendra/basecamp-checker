<?php

namespace App\Models;

use Database\Factories\UserBasecampFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBasecamp extends Model
{
    /** @use HasFactory<UserBasecampFactory> */
    use HasFactory;

    protected $table = 'user_basecamps';

    protected $fillable = ['user_id', 'basecamp_id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'assigned_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }
}

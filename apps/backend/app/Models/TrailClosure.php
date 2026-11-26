<?php

namespace App\Models;

use Database\Factories\TrailClosureFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrailClosure extends Model
{
    /** @use HasFactory<TrailClosureFactory> */
    use HasFactory;

    protected $table = 'trail_closures';

    protected $fillable = ['hiking_trail_id', 'starts_at', 'ends_at', 'reason', 'created_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function hikingTrail(): BelongsTo
    {
        return $this->belongsTo(HikingTrail::class, 'hiking_trail_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

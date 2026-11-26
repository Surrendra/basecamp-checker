<?php

namespace App\Models;

use App\Casts\AuditValues;
use App\Models\Concerns\AppendOnly;
use Database\Factories\AuditLogFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    /** @use HasFactory<AuditLogFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'audit_logs';

    protected $fillable = ['actor_id', 'basecamp_id', 'action', 'subject_table', 'subject_id', 'old_values', 'new_values', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'old_values' => AuditValues::class,
            'new_values' => AuditValues::class,
            'occurred_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\SanctionRuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SanctionRule extends Model
{
    /** @use HasFactory<SanctionRuleFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'sanction_rules';

    protected $fillable = ['violation_type_id', 'code', 'version', 'name', 'description', 'terms', 'effective_from', 'effective_until'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'terms' => 'array',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
        ];
    }

    public function violationType(): BelongsTo
    {
        return $this->belongsTo(ViolationType::class, 'violation_type_id');
    }

    public function hikerSanctions(): HasMany
    {
        return $this->hasMany(HikerSanction::class, 'sanction_rule_id');
    }

    public function scopeEffectiveAt(Builder $query, \DateTimeInterface $at): Builder
    {
        return $query->where('effective_from', '<=', $at)->where(fn (Builder $q) => $q->whereNull('effective_until')->orWhere('effective_until', '>', $at));
    }
}

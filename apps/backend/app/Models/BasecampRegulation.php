<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Database\Factories\BasecampRegulationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BasecampRegulation extends Model
{
    /** @use HasFactory<BasecampRegulationFactory> */
    use AppendOnly, HasFactory;

    protected $table = 'basecamp_regulations';

    protected $fillable = ['basecamp_id', 'code', 'version', 'title', 'content', 'effective_from', 'effective_until', 'is_required'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'effective_from' => 'datetime',
            'effective_until' => 'datetime',
            'is_required' => 'boolean',
        ];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(RegulationAcceptance::class, 'basecamp_regulation_id');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }

    public function scopeEffectiveAt(Builder $query, \DateTimeInterface $at): Builder
    {
        return $query->where('effective_from', '<=', $at)->where(fn (Builder $q) => $q->whereNull('effective_until')->orWhere('effective_until', '>', $at));
    }
}

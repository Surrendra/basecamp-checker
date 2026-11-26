<?php

namespace App\Models;

use Database\Factories\InspectionItemFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionItem extends Model
{
    /** @use HasFactory<InspectionItemFactory> */
    use HasFactory;

    protected $table = 'inspection_items';

    protected $fillable = ['basecamp_id', 'code', 'name', 'category', 'unit', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class, 'basecamp_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(InspectionItemRecord::class, 'inspection_item_id');
    }

    public function scopeForBasecamp(Builder $query, int $basecampId): Builder
    {
        return $query->where($this->qualifyColumn('basecamp_id'), $basecampId);
    }
}

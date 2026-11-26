<?php

namespace App\Models;

use Database\Factories\BasecampSettingFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BasecampSetting extends Model
{
    /** @use HasFactory<BasecampSettingFactory> */
    use HasFactory;

    protected $table = 'basecamp_settings';

    protected $fillable = ['basecamp_id', 'public_name', 'logo_path', 'primary_color', 'public_description', 'reservations_enabled', 'branding'];

    protected function casts(): array
    {
        return [
            'reservations_enabled' => 'boolean',
            'branding' => 'array',
        ];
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

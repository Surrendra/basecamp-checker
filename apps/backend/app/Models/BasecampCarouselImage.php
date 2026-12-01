<?php

namespace App\Models;

use Database\Factories\BasecampCarouselImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BasecampCarouselImage extends Model
{
    /** @use HasFactory<BasecampCarouselImageFactory> */
    use HasFactory;

    protected $fillable = ['path', 'caption', 'sort_order', 'width', 'height', 'is_active'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class);
    }
}

<?php

namespace App\Models;

use Database\Factories\BasecampPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BasecampPhoto extends Model
{
    /** @use HasFactory<BasecampPhotoFactory> */
    use HasFactory;

    protected $fillable = ['path', 'caption', 'sort_order', 'width', 'height'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'width' => 'integer', 'height' => 'integer'];
    }

    public function basecamp(): BelongsTo
    {
        return $this->belongsTo(Basecamp::class);
    }
}

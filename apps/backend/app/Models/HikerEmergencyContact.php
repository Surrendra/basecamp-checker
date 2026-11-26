<?php

namespace App\Models;

use Database\Factories\HikerEmergencyContactFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HikerEmergencyContact extends Model
{
    /** @use HasFactory<HikerEmergencyContactFactory> */
    use HasFactory;

    protected $table = 'hiker_emergency_contacts';

    protected $fillable = ['hiker_id', 'name', 'relationship', 'phone', 'is_primary'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    public function hiker(): BelongsTo
    {
        return $this->belongsTo(Hiker::class, 'hiker_id');
    }
}

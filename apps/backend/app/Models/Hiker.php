<?php

namespace App\Models;

use Database\Factories\HikerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hiker extends Model
{
    /** @use HasFactory<HikerFactory> */
    use HasFactory;

    protected $table = 'hikers';

    protected $fillable = ['user_id', 'full_name', 'birth_date', 'phone', 'email', 'identity_type', 'identity_number'];

    protected $hidden = ['identity_number'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'identity_number' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(HikerEmergencyContact::class, 'hiker_id');
    }

    public function reservationDetails(): HasMany
    {
        return $this->hasMany(ReservationDetail::class, 'hiker_id');
    }
}

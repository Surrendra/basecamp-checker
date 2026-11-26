<?php

namespace App\Models;

use Database\Factories\ViolationTypeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ViolationType extends Model
{
    /** @use HasFactory<ViolationTypeFactory> */
    use HasFactory;

    protected $table = 'violation_types';

    protected $fillable = ['code', 'name', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function sanctionRules(): HasMany
    {
        return $this->hasMany(SanctionRule::class, 'violation_type_id');
    }

    public function hikerViolations(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'violation_type_id');
    }
}

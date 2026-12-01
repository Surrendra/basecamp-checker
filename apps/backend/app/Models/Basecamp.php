<?php

namespace App\Models;

use Database\Factories\BasecampFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Basecamp extends Model
{
    /** @use HasFactory<BasecampFactory> */
    use HasFactory;

    protected $table = 'basecamps';

    protected $fillable = ['mountain_id', 'code', 'name', 'subdomain', 'address', 'latitude', 'longitude', 'contact_phone', 'daily_capacity', 'status'];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'daily_capacity' => 'integer',
        ];
    }

    public function mountain(): BelongsTo
    {
        return $this->belongsTo(Mountain::class, 'mountain_id');
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(UserBasecamp::class, 'basecamp_id');
    }

    public function settingsRecords(): HasMany
    {
        return $this->hasMany(BasecampSetting::class, 'basecamp_id');
    }

    public function hikingTrails(): HasMany
    {
        return $this->hasMany(HikingTrail::class, 'basecamp_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'basecamp_id');
    }

    public function regulations(): HasMany
    {
        return $this->hasMany(BasecampRegulation::class, 'basecamp_id');
    }

    public function regulationAcceptances(): HasMany
    {
        return $this->hasMany(RegulationAcceptance::class, 'basecamp_id');
    }

    public function inspectionItems(): HasMany
    {
        return $this->hasMany(InspectionItem::class, 'basecamp_id');
    }

    public function inspectionItemRecords(): HasMany
    {
        return $this->hasMany(InspectionItemRecord::class, 'basecamp_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'basecamp_id');
    }

    public function settings(): HasOne
    {
        return $this->hasOne(BasecampSetting::class, 'basecamp_id');
    }

    public function carouselImages(): HasMany
    {
        return $this->hasMany(BasecampCarouselImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(BasecampPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_basecamps', 'basecamp_id', 'user_id')->withTimestamps()->withPivot(['id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active']);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where($this->qualifyColumn('status'), $status);
    }
}

<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = ['name', 'email', 'email_verified_at', 'password', 'remember_token', 'is_active'];

    protected $hidden = ['password', 'remember_token', 'is_active'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function hasRole(string $name): bool
    {
        return $this->is_active && $this->roles()->where('name', $name)->where('is_active', true)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function hasPermission(string $permission): bool
    {
        return $this->is_active && ($this->isSuperAdmin() || $this->roles()
            ->where('is_active', true)->whereHas('permissions', fn ($query) => $query->where('name', $permission))->exists());
    }

    public function mountainAssignments(): HasMany
    {
        return $this->hasMany(UserMountain::class);
    }

    public function mountains(): BelongsToMany
    {
        return $this->belongsToMany(Mountain::class, 'user_mountains')->withTimestamps()
            ->withPivot(['id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active']);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }

    public function basecampAssignments(): HasMany
    {
        return $this->hasMany(UserBasecamp::class, 'user_id');
    }

    public function staffAssignmentsMade(): HasMany
    {
        return $this->hasMany(UserBasecamp::class, 'assigned_by');
    }

    public function trailClosuresCreated(): HasMany
    {
        return $this->hasMany(TrailClosure::class, 'created_by');
    }

    public function hikerProfiles(): HasMany
    {
        return $this->hasMany(Hiker::class, 'user_id');
    }

    public function reservationsBooked(): HasMany
    {
        return $this->hasMany(Reservation::class, 'booked_by');
    }

    public function checkoutsVerified(): HasMany
    {
        return $this->hasMany(ReservationDetail::class, 'checkout_verified_by');
    }

    public function reservationStatusChanges(): HasMany
    {
        return $this->hasMany(ReservationStatusLog::class, 'changed_by');
    }

    public function hikerChecksRecorded(): HasMany
    {
        return $this->hasMany(HikerCheckLog::class, 'recorded_by');
    }

    public function regulationAcceptancesRecorded(): HasMany
    {
        return $this->hasMany(RegulationAcceptance::class, 'recorded_by');
    }

    public function wasteInspectionsPerformed(): HasMany
    {
        return $this->hasMany(WasteInspection::class, 'inspected_by');
    }

    public function inspectionEvidencesUploaded(): HasMany
    {
        return $this->hasMany(InspectionEvidence::class, 'uploaded_by');
    }

    public function sharedItemsAssigned(): HasMany
    {
        return $this->hasMany(SharedItemAssignment::class, 'assigned_by');
    }

    public function sharedItemsResolved(): HasMany
    {
        return $this->hasMany(SharedItemAssignment::class, 'resolved_by');
    }

    public function custodyTransfersRecorded(): HasMany
    {
        return $this->hasMany(SharedItemCustodyLog::class, 'transferred_by');
    }

    public function inspectionReconciliationsReviewed(): HasMany
    {
        return $this->hasMany(InspectionReconciliation::class, 'reviewed_by');
    }

    public function violationsReported(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'reported_by');
    }

    public function violationsVerified(): HasMany
    {
        return $this->hasMany(HikerViolation::class, 'verified_by');
    }

    public function sanctionsIssued(): HasMany
    {
        return $this->hasMany(HikerSanction::class, 'issued_by');
    }

    public function sanctionsResolved(): HasMany
    {
        return $this->hasMany(HikerSanction::class, 'resolved_by');
    }

    public function incidentsReported(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'reported_by');
    }

    public function incidentsResolved(): HasMany
    {
        return $this->hasMany(IncidentReport::class, 'resolved_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function hiker(): HasOne
    {
        return $this->hasOne(Hiker::class, 'user_id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')->withTimestamps()->withPivot('id');
    }

    public function basecamps(): BelongsToMany
    {
        return $this->belongsToMany(Basecamp::class, 'user_basecamps', 'user_id', 'basecamp_id')->withTimestamps()->withPivot(['id', 'assigned_by', 'assigned_at', 'revoked_at', 'is_active']);
    }
}

<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use App\Services\Authorization\AccessScopeService;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('reservations.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('reservations.create') && app(AccessScopeService::class)->basecamps($user)->exists();
    }

    /** Register a walk-in guest who starts hiking now. */
    public function walkIn(User $user): bool
    {
        return $user->hasPermission('reservations.checkin') && app(AccessScopeService::class)->basecamps($user)->exists();
    }

    private function allowed(User $user, Reservation $record, string $action): bool
    {
        return $user->hasPermission('reservations.'.$action) && app(AccessScopeService::class)->canAccessBasecamp($user, $record->basecamp_id);
    }

    public function view(User $user, Reservation $record): bool
    {
        return $this->allowed($user, $record, 'view');
    }

    public function update(User $user, Reservation $record): bool
    {
        return $record->status === 'draft' && $this->allowed($user, $record, 'update');
    }

    public function confirm(User $user, Reservation $record): bool
    {
        return in_array($record->status, ['draft', 'confirmed'], true) && $this->allowed($user, $record, 'confirm');
    }

    public function cancel(User $user, Reservation $record): bool
    {
        return in_array($record->status, ['draft', 'confirmed', 'cancelled'], true) && $this->allowed($user, $record, 'cancel');
    }

    public function checkout(User $user, Reservation $record): bool
    {
        return $record->status === 'in_progress' && $this->allowed($user, $record, 'checkout');
    }
}

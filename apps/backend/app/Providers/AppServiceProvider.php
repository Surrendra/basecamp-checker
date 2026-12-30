<?php

namespace App\Providers;

use App\Models\Basecamp;
use App\Models\HikingTrail;
use App\Models\Mountain;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\TrailClosure;
use App\Models\TrailQuota;
use App\Models\User;
use App\Policies\BasecampPolicy;
use App\Policies\HikingTrailPolicy;
use App\Policies\MountainPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\RolePolicy;
use App\Policies\TrailClosurePolicy;
use App\Policies\TrailQuotaPolicy;
use App\Policies\UserPolicy;
use App\Services\Authorization\PermissionCatalog;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (PermissionCatalog::names() as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Mountain::class, MountainPolicy::class);
        Gate::policy(Basecamp::class, BasecampPolicy::class);
        Gate::policy(HikingTrail::class, HikingTrailPolicy::class);
        Gate::policy(TrailQuota::class, TrailQuotaPolicy::class);
        Gate::policy(TrailClosure::class, TrailClosurePolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        // The public frontend proxies every guest, so attempts are limited per reservation code, not per IP.
        RateLimiter::for('self-checkout', fn (Request $request) => Limit::perMinute(5)->by('self-checkout:'.sha1(
            $request->header('X-Basecamp-Host', $request->getHost()).'|'.(is_string($request->input('code')) ? strtoupper(trim($request->input('code'))) : '')
        )));
        ResetPassword::createUrlUsing(fn ($user, $token) => config('app.url').'/reset-password/'.$token.'?email='.urlencode($user->getEmailForPasswordReset()));
    }
}

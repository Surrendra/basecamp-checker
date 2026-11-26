<?php

namespace App\Http\Middleware;

use App\Services\Authorization\AccessScopeService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveAdministrator
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->put('locale', app()->getLocale());
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => __('auth.inactive')], 401);
            }

            return redirect()->route('login')->withErrors(['email' => __('auth.inactive')]);
        }
        abort_unless(app(AccessScopeService::class)->isAdministrator($request->user()) || $request->user()->isSuperAdmin(), 403);

        return $next($request);
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(PasswordRequest $request)
    {
        Password::sendResetLink($request->safe()->only('email') + ['is_active' => true]);

        return back()->with('status', __('passwords.generic'));
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(PasswordRequest $request)
    {
        $status = Password::reset($request->validated() + ['is_active' => true], function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            });
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __('passwords.invalid')]);
        }
        $request->session()->invalidate();
        $request->session()->put('locale', app()->getLocale());
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('passwords.reset'));
    }
}

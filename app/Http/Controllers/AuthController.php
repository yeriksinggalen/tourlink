<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $loginValue = trim($credentials['login']);
        $throttleKey = Str::lower($loginValue) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'login' => __('auth.throttle', ['seconds' => $seconds]),
            ])->onlyInput('login');
        }

        $field = filter_var($loginValue, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($field, $loginValue)->first();

        if ($user && ! $user->isActive()) {
            AuditLog::record('auth.login_inactive', 'User', $user->id, ['login' => $loginValue], $user->id);

            return back()->withErrors([
                'login' => 'Akun Anda sedang dinonaktifkan oleh Administrator.',
            ])->onlyInput('login');
        }

        if (Auth::attempt([$field => $loginValue, 'password' => $credentials['password']], $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();
            AuditLog::record('auth.login', 'User', Auth::id(), ['username' => Auth::user()->username]);

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);
        AuditLog::record('auth.login_failed', 'User', $user?->id, ['login' => $loginValue]);

        return back()->withErrors([
            'login' => __('auth.failed'),
        ])->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            AuditLog::record('auth.logout', 'User', Auth::id());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem TourLink.');
    }
}

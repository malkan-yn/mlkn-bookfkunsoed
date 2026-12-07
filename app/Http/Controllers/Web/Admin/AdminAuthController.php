<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request, ActivityLogService $activityLogs)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withInput($request->only('login'))->withErrors([
                'login' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $ok = Auth::guard('admin')->attempt([
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if (! $ok) {
            RateLimiter::hit($throttleKey, 60);
            $activityLogs->log('admin.login_failed', null, null, null, [
                'login' => $credentials['login'],
            ], $request);

            return back()->withInput($request->only('login'))->withErrors([
                'login' => 'Username/email atau password tidak valid.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $admin = Auth::guard('admin')->user();
        $activityLogs->log('admin.login_success', $admin->id, null, null, [
            'username' => $admin->username,
        ], $request);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request, ActivityLogService $activityLogs)
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            $activityLogs->log('admin.logout', $admin->id, null, null, [], $request);
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'Anda telah keluar dari panel admin.');
    }
}

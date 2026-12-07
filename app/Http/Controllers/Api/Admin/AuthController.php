<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request, ActivityLogService $activityLogs): JsonResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['login']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $attempt = Auth::guard('admin')->attempt([
            $loginField => $credentials['login'],
            'password' => $credentials['password'],
            'is_active' => true,
        ]);

        if (! $attempt) {
            RateLimiter::hit($throttleKey, 60);
            $activityLogs->log('admin.login_failed', null, null, null, [
                'login' => $credentials['login'],
            ], $request);

            return response()->json([
                'message' => 'Username/email atau password tidak valid.',
            ], 401);
        }

        RateLimiter::clear($throttleKey);
        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $admin = Auth::guard('admin')->user();
        $activityLogs->log('admin.login_success', $admin->id, null, null, [
            'username' => $admin->username,
        ], $request);

        return response()->json([
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'username' => $admin->username,
                'email' => $admin->email,
            ],
            'message' => 'Login berhasil.',
        ]);
    }

    public function logout(Request $request, ActivityLogService $activityLogs): JsonResponse
    {
        $admin = Auth::guard('admin')->user();
        if ($admin) {
            $activityLogs->log('admin.logout', $admin->id, null, null, [], $request);
        }

        Auth::guard('admin')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $key = 'login:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            throw ValidationException::withMessages([
                'username' => 'Too many failed sign-in attempts. Try again in 15 minutes.',
            ]);
        }

        $user = User::query()->where('username', $credentials['username'])->first();
        if (!$user || !$user->isActive() || !Auth::getProvider()->validateCredentials($user, ['password' => $credentials['password']])) {
            RateLimiter::hit($key, 15 * 60);
            ActivityLogger::log('login_failed', 'user', $user?->id, [
                'message' => 'Failed login attempt',
                'username' => $credentials['username'],
            ]);
            throw ValidationException::withMessages([
                'username' => 'Invalid username or password.',
            ]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();
        RateLimiter::clear($key);
        ActivityLogger::log('login', 'user', $user->id, [
            'message' => 'User logged in successfully',
            'username' => $user->username,
            'role' => $user->normalizedRole(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            ActivityLogger::log('logout', 'user', Auth::id(), ['message' => 'User logged out']);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}

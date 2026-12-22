<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    public function show()
    {
        if (User::count() === 0) {
            return redirect()->route('setup');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $s = RateLimiter::availableIn($key);

            return back()->withInput($request->only('email'))->withErrors(['email' => "Too many attempts. Try again in {$s} seconds."]);
        }
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! $user->is_active || ! Auth::attempt($data, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withInput($request->only('email'))->withErrors(['email' => $user && ! $user->is_active ? 'This account has been deactivated.' : 'These credentials do not match our records.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

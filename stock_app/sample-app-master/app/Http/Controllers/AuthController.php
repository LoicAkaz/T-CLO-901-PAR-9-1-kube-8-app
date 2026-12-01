<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        return view('login', ['next' => $this->safeNext($request->query('next'))]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Throttle brute force: 5 attempts per minute per email + IP.
        $key = Str::lower($credentials['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Too many attempts. Try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $next = $this->safeNext($request->input('next'));
        if ($next) {
            return redirect($next);
        }

        return redirect()->route($request->user()->isStaff() ? 'dashboard' : 'rentals.mine');
    }

    public function showRegister(Request $request)
    {
        return view('register', ['next' => $this->safeNext($request->query('next'))]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        // Self-registration always creates a customer; staff accounts are created by an admin.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect($this->safeNext($request->input('next')) ?: route('rentals.mine'))
            ->with('success', 'Welcome! Your account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Only same-site relative paths are allowed as a post-login destination (no open redirect). */
    private function safeNext($next): ?string
    {
        if (! is_string($next) || $next === '') {
            return null;
        }

        if (! Str::startsWith($next, '/') || Str::startsWith($next, '//') || Str::contains($next, ['\\', "\n", "\r"])) {
            return null;
        }

        return $next;
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        $rawIdentifier = trim((string) ($request->input('email') ?? $request->input('login') ?? ''));
        $fieldKey = $request->has('email') ? 'email' : 'login';

        $request->merge([$fieldKey => $rawIdentifier]);

        $request->validate([
            $fieldKey => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'admin-login:'.Str::lower($rawIdentifier).'|'.$request->ip();
        $maxAttempts = max(1, (int) config('medicare.security.login_max_attempts', 5));
        $decaySeconds = max(10, (int) config('medicare.security.login_decay_seconds', 60));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([$fieldKey => "Too many login attempts. Please try again in {$seconds} seconds."])
                ->onlyInput('email', 'login');
        }

        $user = $this->findAdminCandidate($rawIdentifier);

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            return back()
                ->withErrors([$fieldKey => 'Invalid administrator credentials.'])
                ->onlyInput('email', 'login');
        }

        if (! $user->canAccessAdminPanel()) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            return back()
                ->withErrors([$fieldKey => 'Access restricted. Only active clinic administrators can sign in.'])
                ->onlyInput('email', 'login');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Welcome back to the Medicare Clinic Admin Panel.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been signed out securely.');
    }

    private function findAdminCandidate(string $identifier): ?User
    {
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', $identifier)->first();
        }

        $normalized = User::normalizePhone($identifier);
        if ($normalized === '') {
            return null;
        }

        return User::query()->where('normalized_phone', $normalized)->first();
    }
}

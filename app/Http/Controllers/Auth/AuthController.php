<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CartService;
use App\Services\ClinicVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ClinicVisitService $clinicVisitService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $rawIdentifier = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));
        $fieldKey = $request->has('login') ? 'login' : 'email';

        $request->merge([$fieldKey => $rawIdentifier]);

        $request->validate([
            $fieldKey => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login:'.Str::lower($rawIdentifier).'|'.$request->ip();
        $maxAttempts = max(1, (int) config('medicare.security.login_max_attempts', 5));
        $decaySeconds = max(10, (int) config('medicare.security.login_decay_seconds', 60));

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([$fieldKey => "Too many login attempts. Please try again in {$seconds} seconds."])
                ->onlyInput('login', 'email');
        }

        $previousSessionId = $request->session()->getId();

        $user = filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL)
            ? User::query()->where('email', $rawIdentifier)->first()
            : $this->clinicVisitService->findUserByPhone($rawIdentifier);

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($throttleKey, $decaySeconds);

            return back()
                ->withErrors([$fieldKey => 'The provided phone number / email or password does not match our records.'])
                ->onlyInput('login', 'email');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors([$fieldKey => 'Your account has been deactivated. Please contact the clinic.'])
                ->onlyInput('login', 'email');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->auditLogger->log('login', $user, "User {$user->email} logged in");

        $this->cartService->mergeSessionCartToUser($user, $previousSessionId);

        if ($user->isSuperAdmin() && config('medicare.mode') === 'central') {
            return redirect()->intended(route('central.clinics.index'))
                ->with('success', 'Welcome to the Super Admin Multi-Instance Control Plane.');
        }

        if ($user->isAdmin() || $user->isSuperAdmin()) {
            return redirect()->intended(route('admin.queue.index'))
                ->with('success', 'Welcome back! Clinic Admin Console is ready.');
        }

        if ($user->isNurse()) {
            return redirect()->intended(route('nurse.dashboard'))
                ->with('success', 'Welcome to the Nurse Clinic Desk.');
        }

        if ($user->isDoctor()) {
            return redirect()->intended(route('doctor.dashboard'))
                ->with('success', 'Welcome Doctor! Your waiting patients list is ready.');
        }

        if ($user->isReceptionist()) {
            return redirect()->intended(route('reception.dashboard'))
                ->with('success', 'Welcome to the Front Desk & Reception Console.');
        }

        if ($user->isPharmacist()) {
            return redirect()->intended(route('pharmacy.dashboard'))
                ->with('success', 'Welcome to the Pharmacy & Dispensing Console.');
        }

        if ($user->isLabTechnician()) {
            return redirect()->intended(route('lab.dashboard'))
                ->with('success', 'Welcome to the Laboratory & Diagnostics Console.');
        }

        if ($user->isAccountant()) {
            return redirect()->intended(route('billing.dashboard'))
                ->with('success', 'Welcome to the Billing & Financial Accounting Console.');
        }

        return redirect()->intended(route('patient.dashboard'))
            ->with('success', 'Welcome back to Medicare Clinic.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $previousSessionId = $request->session()->getId();

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Patient,
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->cartService->mergeSessionCartToUser($user, $previousSessionId);

        return redirect()
            ->route('patient.dashboard')
            ->with('success', 'Registration successful! Welcome to Medicare Clinic.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->auditLogger->log('logout', $user, "User {$user->email} logged out");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been logged out securely.');
    }
}

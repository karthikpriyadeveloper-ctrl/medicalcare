<?php

namespace App\Providers;

use App\Models\Address;
use App\Models\Appointment;
use App\Models\ClinicInvoice;
use App\Models\DoctorOrder;
use App\Models\LabOrder;
use App\Models\MedicalRecord;
use App\Models\Order;
use App\Models\Patient;
use App\Models\PatientVisit;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Policies\AddressPolicy;
use App\Policies\AppointmentPolicy;
use App\Policies\ClinicInvoicePolicy;
use App\Policies\DoctorOrderPolicy;
use App\Policies\LabOrderPolicy;
use App\Policies\MedicalRecordPolicy;
use App\Policies\OrderPolicy;
use App\Policies\PatientPolicy;
use App\Policies\PatientVisitPolicy;
use App\Policies\UserPolicy;
use App\Services\CartService;
use App\Services\RbacService;
use App\Services\ThemeService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if ((bool) config('medicare.security.force_https', false)) {
            URL::forceScheme('https');
        }

        RateLimiter::for('public-forms', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip() ?: 'global');
        });

        RateLimiter::for('password-reset', function (Request $request): Limit {
            return Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });

        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Address::class, AddressPolicy::class);
        Gate::policy(PatientVisit::class, PatientVisitPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(MedicalRecord::class, MedicalRecordPolicy::class);
        Gate::policy(DoctorOrder::class, DoctorOrderPolicy::class);
        Gate::policy(LabOrder::class, LabOrderPolicy::class);
        Gate::policy(ClinicInvoice::class, ClinicInvoicePolicy::class);

        foreach (RbacService::permissionDefinitions() as $permission) {
            $slug = $permission['slug'];
            Gate::define($slug, fn (User $user): bool => $user->hasPermission($slug));
        }

        View::composer('*', function ($view): void {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            $request = request();

            if (! $request->attributes->has('_mc_clinic_settings')) {
                $request->attributes->set('_mc_clinic_settings', WebsiteSetting::allAsMap());
            }

            $clinicSettings = $request->attributes->get('_mc_clinic_settings', []);

            if (! $request->attributes->has('_mc_clinic_theme')) {
                $request->attributes->set('_mc_clinic_theme', ThemeService::resolveClinicTheme($clinicSettings));
            }

            if (! $request->attributes->has('_mc_user_theme_mode')) {
                $cookieMode = $request->cookie(ThemeService::cookieName());
                $request->attributes->set(
                    '_mc_user_theme_mode',
                    ThemeService::resolveUserMode($request->user(), is_string($cookieMode) ? $cookieMode : null, $clinicSettings)
                );
            }

            $view->with('clinicSettings', $clinicSettings);
            $view->with('clinicTheme', $request->attributes->get('_mc_clinic_theme', []));
            $view->with('activeThemeMode', $request->attributes->get('_mc_user_theme_mode', ThemeService::DEFAULT_MODE));
        });

        View::composer(['shop.*'], function ($view): void {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            $request = request();

            if (! $request->attributes->has('_mc_global_cart_count')) {
                $cartCount = 0;
                try {
                    if ($request->hasSession()) {
                        $cartCount = app(CartService::class)->getCartItemCount();
                    }
                } catch (\Throwable) {
                    $cartCount = 0;
                }
                $request->attributes->set('_mc_global_cart_count', $cartCount);
            }

            $view->with('globalCartCount', $request->attributes->get('_mc_global_cart_count', 0));
        });
    }
}

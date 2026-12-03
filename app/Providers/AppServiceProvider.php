<?php

namespace App\Providers;

use App\Models\WebsiteSetting;
use App\Services\MediaStorageService;
use App\Services\ThemeService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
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

        View::composer('*', function ($view): void {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }

            $request = request();

            if (! $request->attributes->has('_mc_clinic_logo_url')) {
                $storedLogo = null;
                try {
                    $storedLogo = WebsiteSetting::query()->where('key', 'clinic_logo')->value('value');
                } catch (\Throwable) {
                    $storedLogo = null;
                }

                $request->attributes->set(
                    '_mc_clinic_logo_url',
                    MediaStorageService::resolveOptionalUrl(is_string($storedLogo) ? $storedLogo : null)
                );
            }

            if (! $request->attributes->has('_mc_clinic_theme')) {
                $request->attributes->set('_mc_clinic_theme', ThemeService::resolveClinicTheme([]));
            }

            if (! $request->attributes->has('_mc_user_theme_mode')) {
                $cookieMode = $request->cookie(ThemeService::cookieName());
                $request->attributes->set(
                    '_mc_user_theme_mode',
                    ThemeService::resolveUserMode($request->user(), is_string($cookieMode) ? $cookieMode : null, [])
                );
            }

            $view->with('clinicLogoUrl', $request->attributes->get('_mc_clinic_logo_url'));
            $view->with('clinicTheme', $request->attributes->get('_mc_clinic_theme', []));
            $view->with('activeThemeMode', $request->attributes->get('_mc_user_theme_mode', ThemeService::DEFAULT_MODE));
        });
    }
}

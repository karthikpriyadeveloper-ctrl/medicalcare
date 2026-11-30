<?php

namespace App\Http\Controllers;

use App\Services\ThemeService;
use App\Support\SchemaMemo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class ThemePreferenceController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:light,dark,system,default'],
        ]);

        $mode = $validated['mode'];
        $cookieName = ThemeService::cookieName();
        $user = $request->user();

        if ($mode === 'default') {
            if ($user && SchemaMemo::hasColumn('users', 'theme_preference')) {
                $user->forceFill(['theme_preference' => null])->save();
            }

            $cookie = Cookie::forget($cookieName);
            $effectiveMode = ThemeService::resolveClinicTheme()['mode'];
        } else {
            if ($user && SchemaMemo::hasColumn('users', 'theme_preference')) {
                $user->forceFill(['theme_preference' => $mode])->save();
            }

            $cookie = Cookie::make(
                $cookieName,
                $mode,
                60 * 24 * 365,
                '/',
                null,
                $request->isSecure(),
                false,
                false,
                'lax'
            );
            $effectiveMode = $mode;
        }

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()
                ->json([
                    'ok' => true,
                    'mode' => $mode,
                    'effective_mode' => $effectiveMode,
                ])
                ->withCookie($cookie);
        }

        return back()->withCookie($cookie);
    }
}

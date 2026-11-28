<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Your account has been deactivated.');
        }

        $requiredPermissions = [];
        foreach ($permissions as $group) {
            foreach (explode('|', $group) as $item) {
                $trimmed = trim($item);
                if ($trimmed !== '') {
                    $requiredPermissions[] = $trimmed;
                }
            }
        }

        if (! $user->hasAnyPermission($requiredPermissions)) {
            abort(403, 'Access denied. You lack permission to access this resource.');
        }

        return $next($request);
    }
}

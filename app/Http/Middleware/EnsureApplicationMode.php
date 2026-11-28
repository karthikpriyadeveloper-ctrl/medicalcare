<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApplicationMode
{
    public function handle(Request $request, Closure $next, string $requiredMode): Response
    {
        $currentMode = (string) config('medicare.mode', 'clinic');

        if ($currentMode !== $requiredMode) {
            abort(404);
        }

        return $next($request);
    }
}

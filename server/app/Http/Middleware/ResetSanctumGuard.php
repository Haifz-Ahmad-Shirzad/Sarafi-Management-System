<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResetSanctumGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::forgetGuards();
        Auth::shouldUse(config('auth.defaults.guard', 'web'));

        try {
            return $next($request);
        } finally {
            Auth::shouldUse(config('auth.defaults.guard', 'web'));
            Auth::forgetGuards();
        }
    }
}

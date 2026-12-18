<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }
        $user = $request->user();
        $kunci = 'tulis:'.($user?->id ?? $request->ip());
        if (RateLimiter::tooManyAttempts($kunci, 60)) {
            throw new ApiException(429, 'RATE_LIMITED', 'Terlalu banyak permintaan. Coba lagi nanti.');
        }
        RateLimiter::hit($kunci, 60);

        return $next($request);
    }
}

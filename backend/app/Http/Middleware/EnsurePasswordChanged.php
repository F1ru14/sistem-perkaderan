<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->must_change_password && ! $request->routeIs('api.me', 'api.change-password', 'api.logout')) {
            throw new ApiException(403, 'PASSWORD_CHANGE_REQUIRED', 'Anda wajib mengganti password sementara sebelum melanjutkan.');
        }

        return $next($request);
    }
}

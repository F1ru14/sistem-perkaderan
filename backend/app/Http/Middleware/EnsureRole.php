<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            throw new ApiException(401, 'UNAUTHENTICATED', 'Autentikasi diperlukan.');
        }
        if (! $user->isActive()) {
            throw new ApiException(403, 'FORBIDDEN', 'Akun Anda nonaktif. Hubungi Admin Perkaderan.');
        }
        if (! in_array($user->role, $roles, true)) {
            throw new ApiException(403, 'FORBIDDEN', 'Anda tidak berwenang mengakses halaman ini.');
        }

        return $next($request);
    }
}

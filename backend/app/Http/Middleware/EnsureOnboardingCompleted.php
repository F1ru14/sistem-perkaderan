<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    /** @var array<int, string> */
    private const RUTE_BOLEH = [
        'api.me',
        'api.change-password',
        'api.logout',
        'api.minat',
        'api.kader.biodata',
        'api.kader.fasilitator-tersedia',
        'api.kader.permintaan-pendampingan',
        'api.tes-minat',
        'api.tes-minat.kirim',
        'api.tes-minat.hasil',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->role === 'kader' && ! $user->onboardingSelesai() && ! $request->routeIs(...self::RUTE_BOLEH)) {
            throw new ApiException(403, 'ONBOARDING_REQUIRED', 'Lengkapi onboarding terlebih dahulu.');
        }

        return $next($request);
    }
}

<?php

use App\Exceptions\ApiException;
use App\Exceptions\StateConflictException;
use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ThrottleWrites;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ThrottleRequestsException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'password.changed' => EnsurePasswordChanged::class,
            'onboarding.gate' => EnsureOnboardingCompleted::class,
            'throttle.writes' => ThrottleWrites::class,
        ]);
        $middleware->statefulApi();
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->api(append: [SecurityHeaders::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $json = function (string $code, string $message, int $status, array $errors = [], array $meta = []) {
            $payload = [
                'message' => $message,
                'code' => $code,
                'errors' => (object) $errors,
            ];
            if ($meta !== []) {
                $payload['meta'] = $meta;
            }

            return response()->json($payload, $status);
        };

        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (ApiException $e, Request $request) use ($json) {
            return $json($e->kode, $e->getMessage(), $e->status, $e->errors, $e->meta);
        });

        $exceptions->render(function (StateConflictException $e, Request $request) use ($json) {
            return $json($e->kode, $e->getMessage(), 409, [], $e->meta);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('VALIDATION_FAILED', 'Data yang dikirim tidak valid.', 422, $e->errors());
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('UNAUTHENTICATED', 'Autentikasi diperlukan.', 401);
            }
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('FORBIDDEN', $e->getMessage() ?: 'Anda tidak berwenang mengakses halaman ini.', 403);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('FORBIDDEN', $e->getMessage() ?: 'Anda tidak berwenang mengakses halaman ini.', 403);
            }
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('NOT_FOUND', 'Data tidak ditemukan.', 404);
            }
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('CSRF_TOKEN_MISMATCH', 'Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.', 419);
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('RATE_LIMITED', 'Terlalu banyak permintaan. Coba lagi nanti.', 429);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $status = $e->getStatusCode();
                $code = match ($status) {
                    403 => 'FORBIDDEN',
                    404 => 'NOT_FOUND',
                    409 => 'STATE_CONFLICT',
                    419 => 'CSRF_TOKEN_MISMATCH',
                    429 => 'RATE_LIMITED',
                    503 => 'SERVICE_UNAVAILABLE',
                    default => $status >= 500 ? 'SERVER_ERROR' : 'VALIDATION_FAILED',
                };
                $message = match ($status) {
                    419 => 'Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.',
                    403 => $e->getMessage() ?: 'Anda tidak berwenang mengakses halaman ini.',
                    404 => 'Data tidak ditemukan.',
                    409 => $e->getMessage() ?: 'Data sudah berubah. Muat ulang halaman lalu coba lagi.',
                    503 => 'Layanan sedang tidak tersedia.',
                    default => $e->getMessage() ?: 'Terjadi kesalahan. Coba lagi.',
                };

                return $json($code, $message, $status);
            }
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($json) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $json('SERVER_ERROR', config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan. Coba lagi.', 500);
            }
        });
    })->create();

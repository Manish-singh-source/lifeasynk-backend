<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCustomer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Session cookies for the web panels, tokens for the mobile app.
        $middleware->statefulApi();

        $middleware->alias([
            'customer' => EnsureCustomer::class,
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // One error shape for the whole API: code, message, field.
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                $field = array_key_first($e->errors());

                return ApiException::json('validation_failed', $e->errors()[$field][0], 422, $field);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiException::json('unauthenticated', __('auth_api.unauthenticated'), 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                $code = match ($e->getStatusCode()) {
                    403 => 'forbidden',
                    404 => 'not_found',
                    419 => 'csrf_mismatch',
                    429 => 'too_many_requests',
                    default => 'error',
                };
                $message = $code === 'error' ? $e->getMessage() : __("auth_api.{$code}");

                return ApiException::json($code, $message, $e->getStatusCode())->withHeaders($e->getHeaders());
            }
        });
    })->create();

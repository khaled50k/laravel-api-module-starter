<?php

declare(strict_types=1);

use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackApiUsage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global API middleware
        $middleware->api(prepend: [
            ForceJsonResponse::class,
            SecurityHeaders::class,
        ]);

        // Track API usage (append to log after response)
        $middleware->api(append: [
            TrackApiUsage::class,
        ]);

        // Middleware aliases
        $middleware->alias([
            'force.json' => ForceJsonResponse::class,
            'security.headers' => SecurityHeaders::class,
            'track.api' => TrackApiUsage::class,
        ]);

        // Sanctum stateful domains (for SPA authentication if needed)
        $middleware->statefulApi();

        // Rate limiting configuration
        $middleware->throttleWithRedis();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Render exceptions as JSON for API requests
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Custom exception rendering for API
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null; // Let default handler deal with web requests
            }

            $response = [
                'success' => false,
                'message' => 'An error occurred',
                'errors' => [],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'error_code' => 'ERROR',
                ],
            ];

            // Handle specific exception types
            if ($e instanceof ValidationException) {
                $response['message'] = 'Validation failed';
                $response['errors'] = $e->errors();
                $response['meta']['error_code'] = 'VALIDATION_ERROR';

                return response()->json($response, Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            if ($e instanceof AuthenticationException) {
                $response['message'] = 'Unauthenticated';
                $response['meta']['error_code'] = 'UNAUTHENTICATED';

                return response()->json($response, Response::HTTP_UNAUTHORIZED);
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                $response['message'] = 'Resource not found';
                $response['meta']['error_code'] = 'NOT_FOUND';

                return response()->json($response, Response::HTTP_NOT_FOUND);
            }

            if ($e instanceof HttpException) {
                $response['message'] = $e->getMessage() ?: 'HTTP Error';
                $response['meta']['error_code'] = match ($e->getStatusCode()) {
                    Response::HTTP_FORBIDDEN => 'FORBIDDEN',
                    Response::HTTP_TOO_MANY_REQUESTS => 'RATE_LIMIT_EXCEEDED',
                    Response::HTTP_METHOD_NOT_ALLOWED => 'METHOD_NOT_ALLOWED',
                    default => 'HTTP_ERROR',
                };

                return response()->json($response, $e->getStatusCode());
            }

            // For other exceptions, show generic message in production
            if (app()->environment('production')) {
                $response['message'] = 'An unexpected error occurred';
                $response['meta']['error_code'] = 'SERVER_ERROR';
            } else {
                $response['message'] = $e->getMessage();
                $response['meta']['error_code'] = 'SERVER_ERROR';
                $response['meta']['exception'] = get_class($e);
                $response['meta']['file'] = $e->getFile();
                $response['meta']['line'] = $e->getLine();

                if (config('api.debug.show_traces', false)) {
                    $response['meta']['trace'] = $e->getTrace();
                }
            }

            return response()->json($response, Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    })->create();

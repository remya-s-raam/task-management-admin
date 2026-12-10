<?php

use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })

    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->shouldRenderJsonWhen(
            function (Request $request, \Throwable $e): bool {
                return $request->is('api/*')
                    || $request->expectsJson();
            }
        );

        $exceptions->respond(
            function (Response $response): Response {

                if (
                    ! request()->is('api/*')
                    || ! ($response instanceof JsonResponse)
                    || $response->getStatusCode() < 400
                ) {
                    return $response;
                }

                $status = $response->getStatusCode();

                $original = $response->getData(true);

                $message = match ($status) {
                    400 => 'Bad request.',
                    401 => 'Unauthenticated.',
                    403 => 'You do not have permission to perform this action.',
                    404 => 'The requested resource was not found.',
                    405 => 'HTTP method not allowed.',
                    409 => 'The request conflicts with the current resource state.',
                    419 => 'Session expired or CSRF token mismatch.',
                    422 => 'Validation failed.',
                    429 => 'Too many requests. Please try again later.',
                    default => $status >= 500
                        ? 'An unexpected server error occurred.'
                        : 'The request could not be completed.',
                };

                $payload = [
                    'success' => false,
                    'message' => $message,
                ];

                if ($status === 422) {
                    $payload['errors'] = $original['errors'] ?? [];
                }

                $response->setData($payload);

                return $response;
            }
        );
    })

    ->create();
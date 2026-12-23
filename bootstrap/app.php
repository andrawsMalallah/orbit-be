<?php

use App\Services\FrontendUrlService;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // The backend has no pages of its own, so anyone opening it is sent to the site.
        // Outside the "web" group on purpose: a redirect needs no session or cookie.
        then: function (): void {
            Route::get('/', fn (FrontendUrlService $frontendUrl) => redirect()->away($frontendUrl->primary()));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Laravel's own "not found" text names the model or route, which visitors shouldn't see.
        $exceptions->render(fn (NotFoundHttpException $exception) => response()->json([
            'message' => 'Not found.',
        ], 404));

        $exceptions->render(fn (ThrottleRequestsException $exception) => response()->json([
            'message' => sprintf(
                'Too many attempts. Please try again in %d seconds.',
                $exception->getHeaders()['Retry-After'] ?? 60,
            ),
        ], 429, $exception->getHeaders()));

        $exceptions->render(fn (PostTooLargeException $exception) => response()->json([
            'message' => 'The file is too large.',
        ], 413));

        // Unexpected errors still go to the log in full. Only the response is shortened.
        $exceptions->respond(function ($response, Throwable $exception) {
            $isUnexpectedError = $response->getStatusCode() === 500
                && ! $exception instanceof HttpExceptionInterface;

            if ($isUnexpectedError && ! config('app.debug')) {
                return response()->json([
                    'message' => 'Something went wrong on the server. Please try again.',
                ], 500);
            }

            return $response;
        });
    })->create();

<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->is('api/public/*')) {
                if ($exception instanceof ValidationException) {
                    return response()->json(['message' => 'Invalid request.', 'errors' => $exception->errors()], 422)->header('Cache-Control', 'no-store');
                }
                $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : ($exception instanceof ModelNotFoundException ? 404 : 503);

                return response()->json(['message' => $status === 404 ? 'Public resource not found.' : ($status === 429 ? 'Too many requests.' : 'Public data is temporarily unavailable.')], $status)->header('Cache-Control', 'no-store');
            }
            if (! $request->expectsJson() || ! $request->is('admin/*')) {
                return null;
            }
            // CSRF and rate-limit failures can precede the web locale middleware.
            $locale = $request->hasSession() ? $request->session()->get('locale') : null;
            app()->setLocale(in_array($locale, SetLocale::SUPPORTED, true) ? $locale : 'id');

            if ($exception instanceof ValidationException) {
                return response()->json(['message' => __('ajax.validation'), 'errors' => $exception->errors()], 422);
            }
            $status = match (true) {
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            $key = match ($status) {
                401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 419 => 'expired',
                422 => 'validation', 429 => 'rate_limited', default => 'server_error',
            };
            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];

            return response()->json(['message' => __('ajax.'.$key)], $status, $headers);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

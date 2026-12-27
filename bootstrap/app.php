<?php

use App\Carriers\Exceptions\CarrierException;
use App\Carriers\Exceptions\CarrierNotActive;
use App\Carriers\Exceptions\CarrierRejected;
use App\Carriers\Exceptions\InvalidCredentials;
use App\Exceptions\InvalidStatusChange;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only these two headers. The addresses to trust are in config/trustedproxy.php.
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->append(SecurityHeaders::class);

        // Changing or resetting the password closes the sessions open elsewhere.
        $middleware->authenticateSessions();

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Laravel keeps the form in the session when it has errors. These must not be there.
        $exceptions->dontFlash(['credentials']);

        // A "no" from the carrier is part of the normal use of the app, not a failure of ours.
        $exceptions->dontReport([CarrierRejected::class, InvalidCredentials::class, CarrierNotActive::class]);

        // PostgreSQL adds the whole row to some of its errors, and it can hold an address.
        $exceptions->report(function (QueryException $exception) {
            Log::error(Str::before($exception->getMessage(), 'DETAIL:'), [
                'sql' => $exception->getSql(),
                'trace' => array_map(
                    fn (array $frame) => ($frame['file'] ?? 'internal').':'.($frame['line'] ?? 0),
                    array_slice($exception->getTrace(), 0, 20),
                ),
            ]);

            return false;
        });

        $exceptions->render(function (CarrierException|InvalidStatusChange $exception, Request $request) {
            $message = $exception instanceof CarrierException
                ? $exception->getMessage()
                : __('carriers.errors.status_changed');

            // Shown like any other error of the form.
            return app(ExceptionHandler::class)->render($request, ValidationException::withMessages(['carrier' => $message]));
        });

        // A form that hits a rate limit stays on its page and shows a message.
        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->header('X-Inertia')) {
                return null;
            }

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Too many attempts. Wait a while and try again.'),
            ]);

            return back();
        });
    })->create();

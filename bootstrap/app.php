<?php

use App\Http\Middleware\AuthResponseHeaders;
use App\Http\Middleware\EnsureAccountReady;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PrivateStartSession;
use App\Http\Middleware\SetLocale;
use App\Services\AccessDestination;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (['farmer', 'association', 'admin'] as $area) {
                Route::middleware(['web', 'auth', 'auth.session', "role:{$area}", 'account.ready'])
                    ->prefix($area)
                    ->name("{$area}.")
                    ->group(base_path("routes/{$area}.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn ($request) => route(AccessDestination::route($request->user())));
        $middleware->prependToPriorityList(AuthenticatesRequests::class, AuthResponseHeaders::class);
        $middleware->web(replace: [StartSession::class => PrivateStartSession::class]);
        $middleware->alias(['account.ready' => EnsureAccountReady::class, 'role' => EnsureRole::class]);
        $middleware->web(append: [AuthResponseHeaders::class, SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token', 'signature', '_token']);
        $exceptions->render(function (Throwable $error, Request $request) {
            if ($request->expectsJson() || ! $request->routeIs('login*', 'register*', 'verification.*', 'password.*', 'account.access', 'logout')) {
                return;
            }
            if (! $error instanceof HttpExceptionInterface || ! in_array($error->getStatusCode(), [403, 419, 429, 500, 503])) {
                return;
            }

            return response()->view('auth.error', ['message' => __('auth.problem.'.$error->getStatusCode()), 'destination' => 'login'], $error->getStatusCode(), $error->getHeaders());
        });
    })->create();

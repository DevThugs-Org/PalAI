<?php

use App\Http\Middleware\EnsureAssociationOfficer;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [__DIR__.'/../routes/web.php', __DIR__.'/../routes/auth.php'],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (['farmer', 'association', 'admin'] as $area) {
                Route::middleware(array_merge(['web', 'auth', "role:{$area}"], $area === 'association' ? [EnsureAssociationOfficer::class] : []))
                    ->prefix($area)
                    ->name("{$area}.")
                    ->group(base_path("routes/{$area}.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn ($request) => route($request->user()->role->name.'.dashboard'));
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

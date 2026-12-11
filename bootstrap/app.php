<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureExploitationIsActive;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'actif' => EnsureAccountIsActive::class,
            'role' => EnsureUserHasRole::class,
            'exploitation.active' => EnsureExploitationIsActive::class,
        ]);
        $middleware->redirectUsersTo('/tableau-de-bord');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, \Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
        $exceptions->dontFlash(['contenu_observation']);
    })->create();

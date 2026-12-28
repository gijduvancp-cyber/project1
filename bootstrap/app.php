<?php

use App\Http\Middleware\StorefrontProfile;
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
        $middleware->web(append: [StorefrontProfile::class]);
        $middleware->trimStrings(except: [fn (Request $request) => $request->is('pos/variants') && $request->boolean('exact')]);
        // Panel, storefront and POS authorization will be developed independently.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Central exception handling is extended as business modules are implemented.
    })->create();

<?php

declare(strict_types=1);

use App\Http\Errors\DomainExceptionResponse;
use App\Http\Errors\NotFoundResponse;
use Domain\Shared\Exceptions\DomainException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Discovery would look in app/Console/Commands: the app path changes only after create().
    ->withCommands([__DIR__.'/../src/App/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        // Cookie-based Sanctum auth for requests coming from the SPA (ADR-0010).
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(fn (DomainException $exception) => DomainExceptionResponse::from($exception));

        // A missing record and another learner's record (policy denyAsNotFound) look the same.
        $exceptions->render(fn (HttpException $exception, Request $request) => $exception->getStatusCode() === 404 && $request->is('api/*')
            ? NotFoundResponse::make()
            : null);
    })->create();

// Application code lives in src/ (App, Domain, Support) instead of app/; see docs/adr/0001.
$app->useAppPath($app->basePath('src/App'));

return $app;

<?php

use App\Http\Middleware\PreventPageCaching;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo('/miners');
        $middleware->append(SecurityHeaders::class);
        // Runs before route binding, so a missing record gets the same headers as someone else's.
        $middleware->prependToPriorityList(SubstituteBindings::class, PreventPageCaching::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Reloading the address left behind by a form submit lands here.
        $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) {
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route('miners.index');
            }
        });

        // Another user's record and a record that does not exist must be answered identically.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() === 404 && $request->expectsJson()) {
                return response()->json(['message' => 'Not Found'], 404);
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

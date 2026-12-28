<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => RoleMiddleware::class]);

        // Quien pide un permiso de sábado sin sesión va a su pantalla de acceso.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('constructores', 'constructores/*') ? route('constructores.entrar') : null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        // Un formulario de validación que se quedó abierto de más (419) vuelve con
        // lo escrito, en vez de la página de error.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419 || ! $request->is('validar')) {
                return null;
            }

            return redirect()->route('validar')
                ->withInput($request->only('folio', 'sello'))
                ->withErrors(['folio' => 'La página caducó. Presiona «Validar» otra vez.']);
        });
    })->create();

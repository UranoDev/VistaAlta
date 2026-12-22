<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La sesión de `/constructores` sola no basta: la cuenta tiene que seguir
 * teniendo el rol Constructor, por si se lo quitaron con la sesión abierta.
 */
class SoloConstructores
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user('constructores')?->puedeEntrarComoConstructor(), 403);

        return $next($request);
    }
}

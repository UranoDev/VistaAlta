<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDeAutorizacion;
use App\Models\AutorizacionDeSabado;
use App\Support\Sabados\RespuestaDeSolicitud;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * El enlace del SMS: abrirlo autoriza la solicitud, sin sesión. La página se envía
 * sola por POST en vez de autorizar con el GET, para que la vista previa que hacen
 * los teléfonos y los operadores al recibir un enlace no autorice nada.
 */
class EnlaceDeAutorizacionController extends Controller
{
    public function mostrar(string $token): View
    {
        return view('pages.autorizar-enlace', [
            'autorizacion' => $this->buscar($token),
            'token' => $token,
        ]);
    }

    public function autorizar(string $token): RedirectResponse
    {
        $autorizacion = $this->buscar($token);

        if ($autorizacion?->estado === EstadoDeAutorizacion::Pendiente) {
            RespuestaDeSolicitud::dar($autorizacion, EstadoDeAutorizacion::Autorizada, null);
        }

        return redirect()->route('autorizar.enlace', ['token' => $token]);
    }

    /** La solicitud de un enlace vigente. */
    private function buscar(string $token): ?AutorizacionDeSabado
    {
        return AutorizacionDeSabado::query()
            ->with('constructor')
            ->where('enlace_hash', hash('sha256', $token))
            ->where('enlace_expira_en', '>', now())
            ->first();
    }
}

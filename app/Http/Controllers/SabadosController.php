<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDeAutorizacion;
use App\Enums\TipoDeAutorizacion;
use App\Http\Requests\SolicitarSabadoRequest;
use App\Models\AutorizacionDeSabado;
use App\Models\User;
use App\Support\Feriados;
use App\Support\Sabados\AvisoDeSolicitud;
use App\Support\Sabados\AvisoPorSms;
use App\Support\Sabados\Horario;
use App\Support\Sabados\RespuestaDeSolicitud;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * `/constructores`: los feriados del año, los accesos para registrarse y entrar, y —con
 * sesión— el formulario para pedir permiso de trabajar un sábado.
 */
class SabadosController extends Controller
{
    public function index(Request $peticion): View
    {
        /** @var User|null $usuario */
        $usuario = $peticion->user('constructores');

        return view('pages.constructores', [
            'anio' => $anio = Feriados::anioVigente(),
            'obligatorios' => Feriados::obligatorios($anio),
            'usuario' => $usuario,
            'solicitadas' => $usuario?->autorizaciones()->vigentes()->reorder('fecha')->orderBy('id')->get() ?? collect(),
        ]);
    }

    /**
     * Todas las solicitudes con su estado. Es pública, así que la vista solo
     * muestra fecha, nombre, constructora y estado.
     */
    public function solicitudes(): View
    {
        return view('pages.constructores-solicitudes', [
            'solicitudes' => AutorizacionDeSabado::query()
                ->vigentes()
                ->with('constructor')
                ->orderBy('fecha')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function autorizar(Request $peticion, AutorizacionDeSabado $autorizacion): RedirectResponse
    {
        // Solo lo pendiente: un rechazo se revierte en el panel, a propósito.
        if ($autorizacion->estado === EstadoDeAutorizacion::Pendiente) {
            RespuestaDeSolicitud::dar($autorizacion, EstadoDeAutorizacion::Autorizada, $peticion->user('web'));
        }

        return redirect()->route('constructores.solicitudes')
            ->with('constructores.info', 'Autorizada. Se le avisó por correo al constructor.');
    }

    public function crear(Request $peticion): View
    {
        $tipo = $peticion->routeIs('constructores.maquinaria') ? TipoDeAutorizacion::Maquinaria : TipoDeAutorizacion::Trabajo;

        // Sin los días que esta persona ya pidió para lo mismo.
        $dias = array_diff_key(Feriados::diasSolicitables($tipo), array_flip(
            $peticion->user('constructores')->autorizaciones()
                ->where('tipo', $tipo)
                ->where('estado', '!=', EstadoDeAutorizacion::Rechazada)
                ->get()
                ->map(fn (AutorizacionDeSabado $a): string => $a->fecha->format('Y-m-d'))
                ->all(),
        ));

        return view('pages.constructores-solicitar', [
            'tipo' => $tipo,
            'dias' => $dias,
            // Lo que esta persona ya pidió para lo mismo, con su estado; lo pasado no se lista.
            'solicitadas' => $peticion->user('constructores')->autorizaciones()
                ->where('tipo', $tipo)
                ->vigentes()
                ->reorder('fecha')
                ->orderBy('id')
                ->get(),
            'feriados' => array_map(fn (array $f): string => $f['fecha']->format('Y-m-d'), Feriados::obligatorios()),
            // La que llega desde el botón de un renglón; si no, el primer día que se
            // puede pedir a partir de mañana.
            'elegida' => $peticion->string('fecha')->toString() ?: (string) array_key_first($dias),
            'horario' => Horario::de($tipo),
        ]);
    }

    public function guardar(SolicitarSabadoRequest $peticion, AvisoPorSms $sms): RedirectResponse
    {
        /** @var User $usuario */
        $usuario = $peticion->user('constructores');
        $fecha = CarbonImmutable::createFromFormat('!Y-m-d', $peticion->validated('fecha'));

        $autorizacion = $usuario->autorizaciones()->create([
            'tipo' => $peticion->tipo(),
            'maquinaria' => $peticion->validated('maquinaria'),
            'calle' => $peticion->validated('calle'),
            'numero' => $peticion->validated('numero'),
            'fecha' => $fecha,
            'condiciones_aceptadas_en' => $peticion->tipo() === TipoDeAutorizacion::Trabajo ? now() : null,
        ]);

        AvisoDeSolicitud::enviar($autorizacion);
        $sms->enviar($autorizacion);

        return redirect()->route('constructores')->with('constructores.info', 'Recibimos tu solicitud '.$peticion->tipo()->para().' para el '.lcfirst(Feriados::enLetra($fecha)).'. La Administración te responde por correo.');
    }
}

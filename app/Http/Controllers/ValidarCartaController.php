<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CartaDeNoAdeudo;
use App\Support\Cartas\PdfDeCarta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * La validación pública de una Carta de No Adeudo: por el enlace del QR, o a mano
 * con el folio y el final del sello. Con el folio solo no se muestra nada.
 */
class ValidarCartaController extends Controller
{
    public function formulario(): View
    {
        return view('pages.validar-carta', ['carta' => null]);
    }

    public function buscar(Request $peticion): RedirectResponse
    {
        $datos = $peticion->validate([
            'folio' => ['required', 'string', 'max:20'],
            'sello' => ['required', 'string', 'size:8'],
        ], attributes: ['sello' => 'final del sello']);

        $carta = CartaDeNoAdeudo::query()->where('folio', (int) preg_replace('/\D/', '', $datos['folio']))->first();

        if ($carta === null || ! hash_equals(substr($carta->sello, -8), $datos['sello'])) {
            return back()->withInput()->withErrors(['folio' => 'No hay ninguna carta con ese folio y ese final de sello.']);
        }

        return redirect()->route('validar.carta', ['codigo' => $carta->codigo]);
    }

    public function ver(string $codigo): View
    {
        return view('pages.validar-carta', [
            'carta' => CartaDeNoAdeudo::query()->where('codigo', $codigo)->firstOrFail(),
        ]);
    }

    /** Solo de una carta que hoy vale: una vencida o cancelada no se vuelve a entregar. */
    public function pdf(string $codigo): StreamedResponse
    {
        $carta = CartaDeNoAdeudo::query()->where('codigo', $codigo)->firstOrFail();
        abort_unless($carta->estado() === 'vigente' && $carta->selloValido(), 404);

        $pdf = PdfDeCarta::generar($carta);

        return response()->streamDownload(fn () => print ($pdf), $carta->clave().'.pdf', ['Content-Type' => 'application/pdf']);
    }
}

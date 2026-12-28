<?php

declare(strict_types=1);

namespace App\Support\Cartas;

use App\Models\CartaDeNoAdeudo;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * El PDF de una carta, de una hoja tamaño carta. Se arma cada vez con los datos
 * guardados en la carta.
 */
final class PdfDeCarta
{
    public static function generar(CartaDeNoAdeudo $carta): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml(self::html($carta));
        $pdf->setPaper('letter');
        $pdf->render();

        return (string) $pdf->output();
    }

    public static function html(CartaDeNoAdeudo $carta): string
    {
        return view('pdf.carta-de-no-adeudo', [
            'carta' => $carta,
            'logo' => 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents(public_path('og-vista-alta.jpg'))),
            'qr' => 'data:image/png;base64,'.base64_encode((new Writer(new GDLibRenderer(300, 1)))->writeString($carta->enlaceDeValidacion())),
        ])->render();
    }
}

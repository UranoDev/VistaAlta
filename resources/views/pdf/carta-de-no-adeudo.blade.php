@php
    $largo = fn ($f) => $f->locale('es_MX')->isoFormat('D [de] MMMM [de] YYYY');
    $mujer = $carta->tratamiento === 'Sra.';
    $datos = $carta->datos;
@endphp
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <title>Carta de no adeudo {{ $carta->clave() }}</title>
    <style>
        @page { margin: 1.3cm 2cm 1.6cm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; line-height: 1.45; color: #1d1d1d; }
        p { margin: 0 0 9pt; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; }
        .centro { text-align: center; font-weight: bold; }
        .chico { font-size: 7pt; line-height: 1.35; color: #444; word-wrap: break-word; }
        .pie { position: fixed; bottom: -0.9cm; left: 0; right: 0; text-align: center; font-size: 8pt; color: #3f7f8c; }
    </style>
</head>
<body>
    <div class="pie">Fraccionamiento VISTA ALTA · {{ $datos['domicilio'] }}</div>

    <table>
        <tr>
            <td style="width: 42%"><img src="{{ $logo }}" style="width: 5.4cm" alt="Vista Alta"></td>
            <td style="text-align: right; padding-top: 14pt">
                CARTA DE NO ADEUDO <strong>{{ $carta->clave() }}</strong><br>
                <span style="font-size: 11.5pt">Tequisquiapan a {{ $largo($carta->fecha_emision) }}</span>
            </td>
        </tr>
    </table>

    <p><strong>A quien corresponda:</strong></p>

    <p>Por medio de la presente, la Administración del <strong>Fraccionamiento Vista Alta</strong>, ubicado en
        {{ $datos['domicilio'] }}, hace constar que:</p>

    <p>{{ $mujer ? 'La' : 'El' }} {{ $carta->tratamiento }} <strong>{{ $carta->propietario }}</strong>, {{ $mujer ? 'propietaria' : 'propietario' }}
        del inmueble ubicado en <strong>{{ $carta->direccion }}</strong>, dentro de este fraccionamiento,
        <strong>SÍ SE ENCUENTRA AL CORRIENTE</strong> en el pago de sus cuotas de mantenimiento ordinario y extraordinario.</p>

    <p class="centro">No presenta adeudos registrados hasta el día {{ $largo($carta->sin_adeudos_hasta) }}.<br>
        La presente carta tiene vigencia de {{ \App\Models\CartaDeNoAdeudo::DIAS_DE_VIGENCIA }} días a partir de su fecha de expedición.</p>

    <p>Se extiende la presente a solicitud del interesado para los fines legales y administrativos que le convengan.</p>

    <p>Sin más por el momento, quedamos a sus órdenes.</p>

    <p>Atentamente<br>
        <strong>Administración Vista Alta</strong><br>
        Tel: {{ $datos['telefono'] }}<br>
        Correo: {{ $datos['correo'] }}</p>

    <p>
        @foreach ($datos['administracion'] as $persona)
            {{ $persona['nombre'] }} - {{ $persona['cargo'] }}<br>
        @endforeach
    </p>

    <p style="font-size: 6.5pt; color: #555">Emitida por {{ $carta->emisor_nombre }}.</p>

    <table style="border-top: 1px solid #bbb">
        <tr>
            <td style="width: 3.2cm; padding-top: 7pt"><img src="{{ $qr }}" style="width: 2.9cm" alt="QR de validación"></td>
            <td style="padding: 7pt 0 0 8pt" class="chico">
                <strong>Documento emitido electrónicamente y sellado digitalmente. No requiere firma autógrafa.
                    Verifica su autenticidad con el código QR.</strong><br><br>
                <strong>Cadena original</strong><br>{{ $carta->cadenaOriginal() }}<br>
                <strong>Sello digital</strong><br>{{ substr($carta->sello, 0, 43) }}<br>{{ substr($carta->sello, 43) }}<br>
                Validación a mano: {{ preg_replace('#^https?://#', '', rtrim((string) config('app.url'), '/')) }}/validar · folio {{ $carta->clave() }}
                y los últimos 8 caracteres del sello.
            </td>
        </tr>
    </table>
</body>
</html>

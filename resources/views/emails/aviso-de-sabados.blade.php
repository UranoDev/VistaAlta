<!DOCTYPE html>
<html lang="es-MX">
<body style="margin:0;padding:24px;background:#f4f1ea;font-family:Arial,Helvetica,sans-serif;color:#1f2a24;">
    <div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #d8d3c4;padding:24px;">
        <p style="margin:0 0 16px;font-size:16px;">{{ $saludo }}</p>

        @foreach ($lineas as $linea)
            <p style="margin:0 0 16px;font-size:16px;line-height:1.5;">{{ $linea }}</p>
        @endforeach

        @if ($codigo)
            <p style="margin:24px 0;font-size:32px;font-weight:bold;letter-spacing:6px;text-align:center;font-family:Menlo,Consolas,monospace;">{{ $codigo }}</p>
        @endif

        @if ($botonUrl)
            <p style="margin:24px 0;text-align:center;">
                <a href="{{ $botonUrl }}"
                   style="display:inline-block;background:#1e4d3b;color:#ffffff;text-decoration:none;font-weight:bold;font-size:16px;padding:14px 24px;">
                    {{ $botonTexto }}
                </a>
            </p>
        @endif

        <p style="margin:0;font-size:13px;line-height:1.5;color:#55605a;">Fraccionamiento Vista Alta · Administración</p>
    </div>
</body>
</html>

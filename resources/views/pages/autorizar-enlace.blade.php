{{-- El enlace del SMS a la Administración. Pendiente: se envía sola y autoriza. --}}
@use('App\Enums\EstadoDeAutorizacion', 'Estado')
@use('App\Support\Feriados')

<x-layout.app title="Autorizar solicitud" descripcion="Autorización de una solicitud de obra." :noindex="true">
    <x-palette-receipt.seccion rotulo="Administración" titulo="Autorizar solicitud">
        <div class="flex flex-col gap-4">
            @if (! $autorizacion)
                <x-palette-receipt.nota variante="aviso">El enlace ya venció o no existe. Autoriza la solicitud desde el panel.</x-palette-receipt.nota>
            @else
                <p class="font-semibold">
                    {{ $autorizacion->constructor->nombreCompleto() }} · {{ $autorizacion->tipo->etiqueta() }} · {{ Feriados::enLetra($autorizacion->fecha) }}
                </p>
                <p class="text-grafito/85">{{ $autorizacion->direccion() }}@if ($autorizacion->maquinaria) · {{ $autorizacion->maquinaria }}@endif</p>

                @if ($autorizacion->estado === Estado::Autorizada)
                    <x-palette-receipt.nota variante="exito">Autorizada. Se le avisó por correo al constructor.</x-palette-receipt.nota>
                @elseif ($autorizacion->estado === Estado::Rechazada)
                    <x-palette-receipt.nota variante="aviso">Esta solicitud ya fue rechazada desde el panel.</x-palette-receipt.nota>
                @else
                    <form method="POST" action="{{ route('autorizar.enlace.confirmar', ['token' => $token]) }}" id="autorizar" data-una-vez>
                        @csrf
                        <x-palette-receipt.boton type="submit" class="w-full min-h-12">Autorizar</x-palette-receipt.boton>
                    </form>
                    <script>document.getElementById('autorizar').submit();</script>
                @endif
            @endif
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

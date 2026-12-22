{{-- Todas las solicitudes, sin sesión. Pública: nada de celular, correo ni notas.
    Con sesión del panel, cada pendiente trae su botón de autorizar. --}}
@use('App\Enums\EstadoDeAutorizacion', 'Estado')
@use('App\Support\Feriados')

<x-layout.app title="Solicitudes" descripcion="Solicitudes de trabajo y de acceso de maquinaria, y su estado." :noindex="true">
    <x-constructores.submenu />

    <x-palette-receipt.seccion rotulo="Constructores" titulo="Solicitudes">
        <div class="flex flex-col gap-5">
            @if (session('constructores.info'))
                <x-palette-receipt.nota variante="exito">{{ session('constructores.info') }}</x-palette-receipt.nota>
            @endif

            @if ($solicitudes->isEmpty())
                <p class="text-grafito/85">Todavía no hay solicitudes.</p>
            @else
                <ul class="flex flex-col divide-y divide-linea border border-linea bg-papel-alto">
                    @foreach ($solicitudes as $solicitud)
                        <li class="flex flex-col gap-2 px-4 py-3 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold">{{ Feriados::enLetra($solicitud->fecha) }} · {{ $solicitud->tipo->etiqueta() }}</span>
                                <span @class([
                                    'cifra px-2 py-0.5 text-[0.6875rem] font-semibold uppercase tracking-[0.08em]',
                                    'bg-menta text-tinta' => $solicitud->estado === Estado::Autorizada,
                                    'bg-sello/8 text-sello' => $solicitud->estado === Estado::Rechazada,
                                    'border border-dashed border-linea text-grafito/70' => $solicitud->estado === Estado::Pendiente,
                                ])>{{ $solicitud->estado->etiqueta() }}</span>
                            </div>
                            <p class="text-grafito/75">
                                {{ $solicitud->constructor->nombreCompleto() }}@if ($solicitud->constructor->constructora) · {{ $solicitud->constructor->constructora }}@endif
                            </p>
                            @if (auth('web')->user()?->hasRole('admin'))
                                @if ($solicitud->estado === Estado::Pendiente)
                                    <form method="POST" action="{{ route('constructores.solicitudes.autorizar', $solicitud) }}" class="self-start" data-una-vez>
                                        @csrf
                                        <x-palette-receipt.boton type="submit" class="min-h-11">Autorizar</x-palette-receipt.boton>
                                    </form>
                                @endif
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            <x-palette-receipt.boton :href="route('constructores.solicitar')" class="w-full min-h-12">Solicitar permiso</x-palette-receipt.boton>
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

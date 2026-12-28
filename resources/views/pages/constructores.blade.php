{{--
    Autorización de trabajo en sábado: los feriados del año, los accesos. Fuera del menú y de los buscadores:
    se comparte como enlace.
--}}
@php
    $fecha = fn ($f) => \Illuminate\Support\Str::ucfirst($f->locale('es_MX')->isoFormat('dddd D [de] MMMM'));
@endphp

<x-layout.app title="Calendario"
              descripcion="Días feriados y solicitud de permiso para trabajar en sábado en Vista Alta."
              :noindex="true">

    <x-constructores.submenu />

    <x-palette-receipt.seccion rotulo="Constructores" titulo="Calendario">
        <div class="flex flex-col gap-6">
            @if ($usuario)
                <p role="status" class="flex items-center gap-2 self-start bg-menta px-3 py-1.5 text-sm font-semibold text-tinta">
                    <span aria-hidden="true" class="size-2.5 rounded-full bg-tinta"></span>
                    Sesión iniciada: {{ $usuario->nombreCompleto() }}
                </p>
            @endif

            @if (session('constructores.info'))
                <x-palette-receipt.nota variante="exito">{{ session('constructores.info') }}</x-palette-receipt.nota>
            @endif

            {{-- Feriados --}}
            <div>
                <h3 class="text-lg font-bold tracking-tight">Días feriados de {{ $anio }}</h3>

                <x-palette-receipt.nota variante="aviso" class="mt-2">
                    En los días feriados no se permite el acceso de trabajadores, ni la entrega de
                    material, ni el ingreso de maquinaria: <strong class="font-bold">no se permite ninguna actividad en estos días</strong>.
                </x-palette-receipt.nota>
                <ul class="mt-2 flex flex-col divide-y divide-linea border border-linea bg-papel-alto">
                    @foreach ($obligatorios as $f)
                        <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3 text-sm">
                            <span>
                                <span class="font-semibold">{{ $fecha($f['fecha']) }}</span>
                                <span class="text-grafito/80"> · {{ $f['nombre'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Permisos: sin sesión, cada botón lleva primero a iniciar sesión. --}}
            <x-palette-receipt.tarjeta :troquel="false">
                <div class="flex flex-col gap-4">
                    <x-palette-receipt.boton :href="route('constructores.solicitar')" class="w-full min-h-12">Solicitar acceso en sábado</x-palette-receipt.boton>
                    <x-palette-receipt.boton :href="route('constructores.maquinaria')" class="w-full min-h-12">Solicitar acceso de maquinaria</x-palette-receipt.boton>
                </div>
            </x-palette-receipt.tarjeta>

            <x-constructores.solicitadas :solicitadas="$solicitadas" :con-tipo="true" />
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

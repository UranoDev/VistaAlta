{{--
    Autorización de trabajo en sábado: los feriados del año, los accesos. Fuera del menú y de los buscadores:
    se comparte como enlace.
--}}
@php
    $fecha = fn ($f) => \Illuminate\Support\Str::ucfirst($f->locale('es_MX')->isoFormat('dddd D [de] MMMM'));
@endphp

<x-layout.app title="Autorización de trabajo en sábado"
              descripcion="Días feriados y solicitud de permiso para trabajar en sábado en Vista Alta."
              :noindex="true">

    <x-constructores.submenu />

    <x-palette-receipt.seccion rotulo="Constructores" titulo="Autorización de trabajo en sábado">
        <div class="flex flex-col gap-6">
            {{-- Si hay sesión o no, a la vista antes que todo lo demás. --}}
            <p role="status" @class([
                'flex items-center gap-2 self-start px-3 py-1.5 text-sm font-semibold',
                'bg-menta text-tinta' => $usuario,
                'border border-dashed border-linea text-grafito/70' => ! $usuario,
            ])>
                <span aria-hidden="true" @class(['size-2.5 rounded-full', 'bg-tinta' => $usuario, 'border border-grafito/50' => ! $usuario])></span>
                {{ $usuario ? 'Sesión iniciada: '.$usuario->nombreCompleto() : 'Sin sesión iniciada' }}
            </p>

            @if (session('constructores.info'))
                <x-palette-receipt.nota variante="exito">{{ session('constructores.info') }}</x-palette-receipt.nota>
            @endif

            <p class="border-l-4 border-tinta bg-menta/45 px-5 py-4 text-lg font-semibold leading-snug text-tinta sm:text-xl">
                Los sábados de 7:00 a 13:00 se puede trabajar con autorización de la Administración, sin
                herramientas mecánicas y sin hacer ruido. La maquinaria entra de lunes a
                viernes, también con autorización. Pide los permisos desde esta página.
            </p>

            {{-- Acceso --}}
            <x-palette-receipt.tarjeta :troquel="false">
                @if ($usuario)
                    <div class="flex flex-col gap-4">
                        <x-palette-receipt.boton :href="route('constructores.solicitar')" class="w-full min-h-12">Solicitar permiso para trabajar</x-palette-receipt.boton>
                        <x-palette-receipt.boton :href="route('constructores.maquinaria')" variante="contorno" class="w-full min-h-12">Solicitar acceso de maquinaria</x-palette-receipt.boton>
                    </div>
                @else
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <x-palette-receipt.boton :href="route('constructores.registro')" class="min-h-12 sm:flex-1">Registrarme</x-palette-receipt.boton>
                        <x-palette-receipt.boton :href="route('constructores.entrar')" variante="contorno" class="min-h-12 sm:flex-1">Iniciar sesión</x-palette-receipt.boton>
                    </div>
                @endif
            </x-palette-receipt.tarjeta>

            {{-- Feriados --}}
            <div>
                <h3 class="text-lg font-bold tracking-tight">Días feriados de {{ $anio }}</h3>

                <h4 class="mt-4 text-base font-bold">Obligatorios</h4>
                <x-palette-receipt.nota variante="aviso" class="mt-2">
                    En los días feriados obligatorios no se permite el acceso de trabajadores, la entrega de
                    material ni el ingreso de maquinaria: no se permite ninguna actividad en esos días.
                </x-palette-receipt.nota>
                <ul class="mt-2 flex flex-col divide-y divide-linea border border-linea bg-papel-alto">
                    @foreach ($obligatorios as $f)
                        <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3 text-sm">
                            <span>
                                <span class="font-semibold">{{ $fecha($f['fecha']) }}</span>
                                <span class="text-grafito/80"> · {{ $f['nombre'] }}</span>
                            </span>
                            @if ($usuario)
                                <span class="font-medium text-sello">No se permite el trabajo</span>
                            @endif
                        </li>
                    @endforeach
                </ul>

                <h4 class="mt-6 text-base font-bold">Opcionales</h4>
                <ul class="mt-2 flex flex-col divide-y divide-linea border border-linea bg-papel-alto">
                    @foreach ($opcionales as $f)
                        @php $dia = $f['fecha']->format('Y-m-d'); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3 text-sm">
                            <span>
                                <span class="font-semibold">{{ $fecha($f['fecha']) }}</span>
                                <span class="text-grafito/80"> · {{ $f['nombre'] }}</span>
                            </span>
                            @if ($usuario)
                                <div class="flex flex-wrap items-center gap-2">
                                    @foreach (['trabajo' => ['constructores.solicitar', 'Pedir Autorización'], 'maquinaria' => ['constructores.maquinaria', 'Pedir maquinaria']] as $tipo => [$ruta, $texto])
                                        @if ($pedidos->has($tipo.' '.$dia))
                                            <span class="cifra text-[0.6875rem] font-semibold uppercase tracking-[0.08em]">{{ ucfirst($tipo) }}: {{ $pedidos[$tipo.' '.$dia] }}</span>
                                        @elseif ($f['fecha']->isAfter(today()) && \App\Support\Feriados::admiteSolicitud($f['fecha'], \App\Enums\TipoDeAutorizacion::from($tipo)))
                                            <x-palette-receipt.boton :href="route($ruta, ['fecha' => $dia])" variante="contorno" class="min-h-11">{{ $texto }}</x-palette-receipt.boton>
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

{{-- Validar una Carta de No Adeudo: el destino del QR y la búsqueda a mano. --}}
@php
    $largo = fn ($f) => $f->locale('es_MX')->isoFormat('D [de] MMMM [de] YYYY');
    $campo = 'block w-full border border-linea bg-papel-alto px-3 py-2.5 text-base';
@endphp

<x-layout.app title="Validar carta de no adeudo" descripcion="Comprueba que una carta de no adeudo de Vista Alta es auténtica." :noindex="true">
    <x-palette-receipt.seccion rotulo="Administración" titulo="Validar carta de no adeudo">
        <div class="flex flex-col gap-4">
            @if ($carta)
                @if (! $carta->selloValido())
                    <x-palette-receipt.nota variante="aviso">El sello no corresponde a los datos. No des por buena esta carta y consulta a la Administración.</x-palette-receipt.nota>
                @elseif ($carta->estado() === 'vigente')
                    <x-palette-receipt.nota variante="exito">Carta auténtica y vigente.</x-palette-receipt.nota>
                @elseif ($carta->estado() === 'vencida')
                    <x-palette-receipt.nota variante="aviso">Carta auténtica, pero <strong>vencida</strong> desde el {{ $largo($carta->vigente_hasta->addDay()) }}.</x-palette-receipt.nota>
                @else
                    <x-palette-receipt.nota variante="aviso">Esta carta fue <strong>cancelada</strong> por la Administración. Ya no es válida.</x-palette-receipt.nota>
                @endif

                <dl class="divide-y divide-linea border border-linea bg-papel-alto">
                    @foreach ([
                        'Folio' => $carta->clave(),
                        'Fecha de emisión' => $largo($carta->fecha_emision),
                        'Propietario' => $carta->tratamiento.' '.$carta->propietario,
                        'Propiedad' => $carta->direccion,
                        'Sin adeudos hasta' => $largo($carta->sin_adeudos_hasta),
                        'Vigente hasta' => $largo($carta->vigente_hasta),
                        'Emitida por' => $carta->emisor_nombre,
                    ] as $nombre => $valor)
                        <div class="px-4 py-3">
                            <dt class="text-xs font-semibold text-grafito/70">{{ $nombre }}</dt>
                            <dd class="text-base">{{ $valor }}</dd>
                        </div>
                    @endforeach
                </dl>
                @if ($carta->selloValido() && $carta->estado() === 'vigente')
                    <x-palette-receipt.boton :href="route('validar.pdf', ['codigo' => $carta->codigo])" class="w-full min-h-12">Descargar PDF</x-palette-receipt.boton>
                @endif
                <p class="text-sm text-grafito/80">Compara estos datos con los del documento que te entregaron.</p>
                <p class="break-all text-xs text-grafito/70">Sello digital: {{ $carta->sello }}</p>
                <p class="text-center text-sm"><a href="{{ route('validar') }}" class="underline underline-offset-2">Validar otra carta</a></p>
            @else
                <form method="POST" action="{{ route('validar.buscar') }}" class="flex flex-col gap-4">
                    @csrf
                    <div class="space-y-1.5">
                        <label for="folio" class="block text-sm font-semibold">Folio</label>
                        <input type="text" id="folio" name="folio" required maxlength="20" placeholder="CNA012" value="{{ old('folio') }}" class="{{ $campo }}">
                        @error('folio')<p class="text-xs font-medium text-sello">{{ $message }}</p>@enderror
                    </div>
                    <div class="space-y-1.5">
                        <label for="sello" class="block text-sm font-semibold">Últimos 8 caracteres del sello digital</label>
                        <input type="text" id="sello" name="sello" required minlength="8" maxlength="8" autocapitalize="off" autocomplete="off" value="{{ old('sello') }}" class="{{ $campo }} font-mono">
                        @error('sello')<p class="text-xs font-medium text-sello">{{ $message }}</p>@enderror
                        <p class="text-xs text-grafito/70">Distingue mayúsculas y minúsculas.</p>
                    </div>
                    <x-palette-receipt.boton type="submit" class="w-full min-h-12">Validar</x-palette-receipt.boton>
                </form>
            @endif
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

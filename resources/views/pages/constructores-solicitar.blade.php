{{-- Solicitud de 7:00 a 13:00: trabajo (sábado o feriado opcional) o maquinaria (lunes a viernes). --}}
@php
    $deMaquinaria = $tipo === \App\Enums\TipoDeAutorizacion::Maquinaria;
    $titulo = $deMaquinaria ? 'Solicitar acceso de maquinaria' : 'Solicitar permiso para trabajar';
@endphp
<x-layout.app :title="$titulo" descripcion="Solicitud de permiso de trabajo o de acceso de maquinaria." :noindex="true">
    <x-constructores.submenu />

    <x-palette-receipt.seccion rotulo="Constructores" :titulo="$titulo">
        <form method="POST" action="{{ route($deMaquinaria ? 'constructores.maquinaria.store' : 'constructores.solicitar.store') }}" class="flex flex-col gap-5" data-una-vez>
            @csrf

            <x-palette-receipt.tarjeta :troquel="false">
                <div class="flex flex-col gap-4">
                    <div class="space-y-1.5">
                        <label for="fecha" class="block text-sm font-semibold">Día que pides *</label>
                        @if ($deMaquinaria)
                            {{-- Sin script queda el campo de fecha del navegador; con él, un calendario
                                 que solo deja tocar los días que se pueden pedir. --}}
                            <div data-calendario data-dias="{{ json_encode(array_keys($dias)) }}" data-feriados="{{ json_encode($feriados) }}">
                                <input type="date" id="fecha" name="fecha" required value="{{ old('fecha', $elegida) }}"
                                       min="{{ array_key_first($dias) }}" max="{{ array_key_last($dias) }}"
                                       class="block w-full border bg-papel-alto px-3 py-2.5 text-base {{ $errors->has('fecha') ? 'border-sello' : 'border-linea' }}">
                            </div>
                        @else
                            <select id="fecha" name="fecha" required
                                    class="block w-full border bg-papel-alto px-3 py-2.5 text-base {{ $errors->has('fecha') ? 'border-sello' : 'border-linea' }}">
                                <option value="">Elige un día</option>
                                @foreach ($dias as $valor => $texto)
                                    <option value="{{ $valor }}" @selected(old('fecha', $elegida) === $valor)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('fecha')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-grafito/70">
                            {{ $deMaquinaria ? 'De lunes a viernes. En los feriados obligatorios no entra maquinaria.' : 'Sábados y feriados opcionales. Los obligatorios no aparecen porque no se permite ninguna actividad.' }}
                        </p>
                    </div>

                    <fieldset class="space-y-1.5">
                        <legend class="text-sm font-semibold">Calle *</legend>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach (\App\Enums\Calle::opciones() as $calle)
                                <label class="flex min-h-11 cursor-pointer items-center gap-2 border bg-papel-alto px-2.5 text-base {{ $errors->has('calle') ? 'border-sello' : 'border-linea' }}">
                                    <input type="radio" name="calle" value="{{ $calle }}" required @checked(old('calle') === $calle) class="size-5 shrink-0 accent-[var(--color-tinta)]">
                                    <span>{{ $calle }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('calle')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="space-y-1.5">
                        <label for="numero" class="block text-sm font-semibold">Número *</label>
                        <input type="text" id="numero" name="numero" required maxlength="60" value="{{ old('numero') }}"
                               class="block w-full border bg-papel-alto px-3 py-2.5 text-base {{ $errors->has('numero') ? 'border-sello' : 'border-linea' }}">
                        @error('numero')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-grafito/70">Número oficial, o manzana y lote.</p>
                    </div>

                    @if ($deMaquinaria)
                        <div class="space-y-1.5">
                            <label for="maquinaria" class="block text-sm font-semibold">Maquinaria que va a entrar *</label>
                            <input type="text" id="maquinaria" name="maquinaria" required maxlength="255" value="{{ old('maquinaria') }}"
                                   class="block w-full border bg-papel-alto px-3 py-2.5 text-base {{ $errors->has('maquinaria') ? 'border-sello' : 'border-linea' }}">
                            @error('maquinaria')
                                <p class="text-xs font-medium text-sello">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @unless ($deMaquinaria)
                        <div class="flex flex-col gap-1.5">
                            <label class="flex items-start gap-3 text-[0.9375rem] leading-snug">
                                <input type="checkbox" name="acepto_condiciones" value="1" @checked(old('acepto_condiciones')) class="mt-0.5 size-5 shrink-0 accent-[var(--color-tinta)]">
                                <span>
                                    Me comprometo a no usar herramientas mecánicas, a no hacer ruido excesivo y a trabajar solo {{ $horario }}. *
                                </span>
                            </label>
                            @error('acepto_condiciones')
                                <p class="text-xs font-medium text-sello">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless
                </div>
            </x-palette-receipt.tarjeta>

            <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Enviar solicitud</x-palette-receipt.boton>
            <p class="text-center text-sm"><a href="{{ route('constructores') }}" class="text-grafito/75 underline underline-offset-2">Volver</a></p>
        </form>
    </x-palette-receipt.seccion>
</x-layout.app>

{{-- Solicitud de permiso para trabajar un sábado, de 7:00 a 13:00, con el compromiso de las condiciones. --}}
<x-layout.app title="Solicitar permiso para trabajar" descripcion="Solicitud de permiso para trabajar en sábado." :noindex="true">
    <x-palette-receipt.seccion rotulo="Constructores" titulo="Solicitar permiso para trabajar">
        <form method="POST" action="{{ route('constructores.solicitar.store') }}" class="flex flex-col gap-5" data-una-vez>
            @csrf

            <x-palette-receipt.tarjeta :troquel="false">
                <div class="flex flex-col gap-4">
                    <div class="space-y-1.5">
                        <label for="fecha" class="block text-sm font-semibold">Día que pides *</label>
                        <select id="fecha" name="fecha" required
                                class="block w-full border bg-papel-alto px-3 py-2.5 text-base {{ $errors->has('fecha') ? 'border-sello' : 'border-linea' }}">
                            <option value="">Elige un día</option>
                            @foreach ($dias as $valor => $texto)
                                <option value="{{ $valor }}" @selected(old('fecha', $elegida) === $valor)>{{ $texto }}</option>
                            @endforeach
                        </select>
                        @error('fecha')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-grafito/70">Sábados y feriados opcionales. Los obligatorios no aparecen porque no se permite ninguna actividad.</p>
                    </div>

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
                </div>
            </x-palette-receipt.tarjeta>

            <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Enviar solicitud</x-palette-receipt.boton>
            <p class="text-center text-sm"><a href="{{ route('constructores') }}" class="text-grafito/75 underline underline-offset-2">Volver</a></p>
        </form>
    </x-palette-receipt.seccion>
</x-layout.app>

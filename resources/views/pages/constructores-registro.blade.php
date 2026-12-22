{{-- Registro de constructores: nombre, apellido, constructora (opcional), celular y correo, con declaración. --}}
<x-layout.app title="Registro de constructores"
              descripcion="Registro para pedir permiso de trabajar en sábado en Vista Alta."
              :noindex="true">

    <x-palette-receipt.seccion rotulo="Constructores" titulo="Registro">
        <form method="POST" action="{{ route('constructores.registro.store') }}" class="flex flex-col gap-5" data-una-vez>
            @csrf

            @if (session('constructores.aviso'))
                <x-palette-receipt.nota variante="aviso">{{ session('constructores.aviso') }}</x-palette-receipt.nota>
            @endif

            @if ($errors->any())
                <x-palette-receipt.nota variante="aviso">Revisa los campos marcados en rojo y vuelve a enviar.</x-palette-receipt.nota>
            @endif

            <div class="sr-only" aria-hidden="true">
                <label for="sitio_web">No llenes este campo</label>
                <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off" value="">
            </div>

            <x-palette-receipt.tarjeta :troquel="false">
                <div class="flex flex-col gap-4">
                    <x-palette-receipt.campo nombre="nombre" etiqueta="Nombre *" :value="old('nombre')" autocomplete="given-name" maxlength="255" required autofocus />
                    <x-palette-receipt.campo nombre="apellido" etiqueta="Apellido *" :value="old('apellido')" autocomplete="family-name" maxlength="255" required />
                    <x-palette-receipt.campo nombre="constructora" etiqueta="Constructora (opcional)" :value="old('constructora')" autocomplete="organization" maxlength="255" />
                    <x-palette-receipt.campo nombre="telefono" etiqueta="Celular *" tipo="tel" inputmode="tel" autocomplete="tel-national" :value="old('telefono')" placeholder="10 dígitos" required />
                    <x-palette-receipt.campo nombre="correo" etiqueta="Correo electrónico *" tipo="email" inputmode="email" autocomplete="email" :value="old('correo')" placeholder="nombre@correo.com" required />
                    <p class="text-sm text-grafito/75">
                        Te mandamos un código al correo y otro por SMS al celular. Con los dos verificados el registro queda listo.
                    </p>
                </div>
            </x-palette-receipt.tarjeta>

            <x-palette-receipt.tarjeta :troquel="false">
                <div class="flex flex-col gap-4">
                    @php $casilla = 'flex items-start gap-3 text-[0.9375rem] leading-snug'; @endphp

                    <div class="flex flex-col gap-1.5">
                        <label class="{{ $casilla }}">
                            <input type="checkbox" name="declaro_constructor" value="1" @checked(old('declaro_constructor')) class="mt-0.5 size-5 shrink-0 accent-[var(--color-tinta)]">
                            <span>Declaro que soy propietario y constructor. *</span>
                        </label>
                        @error('declaro_constructor')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="{{ $casilla }}">
                            <input type="checkbox" name="acepto_aviso" value="1" @checked(old('acepto_aviso')) class="mt-0.5 size-5 shrink-0 accent-[var(--color-tinta)]">
                            <span>
                                He leído el
                                <a href="{{ route('privacidad') }}" target="_blank" rel="noopener" class="font-medium text-tinta underline underline-offset-2">aviso de privacidad</a>
                                y autorizo el uso de mis datos para este registro. *
                            </span>
                        </label>
                        @error('acepto_aviso')
                            <p class="text-xs font-medium text-sello">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-palette-receipt.tarjeta>

            <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Registrarme</x-palette-receipt.boton>

            <p class="text-center text-sm text-grafito/75">
                ¿Ya tienes cuenta? <a href="{{ route('constructores.entrar') }}" class="font-medium text-tinta underline underline-offset-2">Iniciar sesión</a>
            </p>
        </form>
    </x-palette-receipt.seccion>
</x-layout.app>

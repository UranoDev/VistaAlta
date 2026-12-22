{{-- Iniciar sesión: el correo y el código que llega a ese correo. La sesión dura 30 días. --}}
<x-layout.app title="Iniciar sesión" descripcion="Entra para pedir permiso de trabajar en sábado." :noindex="true">
    <x-palette-receipt.seccion rotulo="Constructores" titulo="Iniciar sesión">
        @if ($estado === 'correo')
            <form method="POST" action="{{ route('constructores.entrar.correo') }}" class="flex flex-col gap-5" data-una-vez>
                @csrf
                <x-palette-receipt.tarjeta :troquel="false">
                    <div class="flex flex-col gap-4">
                        <x-palette-receipt.campo nombre="correo" etiqueta="Correo electrónico" tipo="email" inputmode="email" autocomplete="email" :value="old('correo')" placeholder="nombre@correo.com" required />
                        <p class="text-sm text-grafito/75">Te mandamos un código de 6 dígitos a ese correo. La sesión dura 30 días.</p>
                    </div>
                </x-palette-receipt.tarjeta>
                <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Mandarme el código</x-palette-receipt.boton>
                <p class="text-center text-sm text-grafito/75">
                    ¿No tienes cuenta? <a href="{{ route('constructores.registro') }}" class="font-medium text-tinta underline underline-offset-2">Registrarme</a>
                </p>
            </form>
        @else
            <div class="flex flex-col gap-5">
                @if (session('constructores.info'))
                    <x-palette-receipt.nota variante="exito">{{ session('constructores.info') }}</x-palette-receipt.nota>
                @endif

                <form method="POST" action="{{ route('constructores.entrar.verificar') }}" class="flex flex-col gap-5" data-una-vez>
                    @csrf
                    <x-palette-receipt.tarjeta :troquel="false">
                        <div class="flex flex-col gap-4">
                            <p class="text-sm text-grafito/75">Si el correo {{ $correo }} tiene cuenta, le mandamos un código de 6 dígitos.</p>
                            <x-palette-receipt.campo nombre="codigo" etiqueta="Código" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required />
                        </div>
                    </x-palette-receipt.tarjeta>
                    <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Entrar</x-palette-receipt.boton>
                </form>

                <form method="POST" action="{{ route('constructores.entrar.reenviar') }}" class="text-center">
                    @csrf
                    <button type="submit" class="text-sm text-grafito/70 underline underline-offset-2 hover:text-tinta">Mandar otro código</button>
                    @error('reenvio')
                        <p class="mt-1 text-xs font-medium text-sello">{{ $message }}</p>
                    @enderror
                </form>
                <p class="text-center text-sm text-grafito/75">
                    <a href="{{ route('constructores.entrar') }}" class="underline underline-offset-2">Usar otro correo</a> ·
                    <a href="{{ route('constructores.registro') }}" class="underline underline-offset-2">Registrarme</a>
                </p>
            </div>
        @endif
    </x-palette-receipt.seccion>
</x-layout.app>

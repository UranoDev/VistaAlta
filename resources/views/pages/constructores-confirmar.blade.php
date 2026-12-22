{{--
    Verificación del registro de constructores. Estados: `pendiente` (código del
    correo y código del SMS, por separado), `enlace` (botón del correo; el GET no
    verifica), `enlace-vencido` y `enlace-invalido`.
--}}
@use('App\Support\Registro\ConfirmacionDelRegistro', 'Verificacion')
@php
    $contacto = config('contenido.correo_contacto');
    $verificado = $verificado ?? ['correo' => false, 'telefono' => false];
    $enviados = $enviados ?? ['correo' => true, 'telefono' => true];
    $destinos = $destinos ?? ['correo' => null, 'telefono' => null];
    $titulos = ['correo' => 'Correo', 'telefono' => 'Celular'];
    $chips = ['si' => 'bg-menta text-tinta', 'no' => 'border border-dashed border-linea text-grafito/55'];
    $entrada = 'block w-full max-w-48 border bg-papel-alto px-3 py-2.5 text-base placeholder:text-grafito/40';
@endphp

<x-layout.app title="Verifica tu registro" descripcion="Verifica tu correo y tu celular." :noindex="true">
    <x-palette-receipt.seccion rotulo="Constructores" :titulo="match ($estado) {
        'enlace' => 'Verifica tu correo',
        'enlace-vencido', 'enlace-invalido' => 'Este enlace ya no sirve',
        default => 'Verifica tu correo y tu celular',
    }">

        @if ($estado === 'enlace')
            <x-palette-receipt.tarjeta>
                <form method="POST" action="{{ $accion }}" class="flex flex-col gap-4" data-una-vez>
                    @csrf
                    <p class="text-grafito/85">Toca el botón para verificar tu correo.</p>
                    <x-palette-receipt.boton type="submit" class="w-full min-h-14 text-base">Verificar mi correo</x-palette-receipt.boton>
                </form>
            </x-palette-receipt.tarjeta>

        @elseif ($estado === 'enlace-vencido')
            <x-palette-receipt.nota variante="aviso">
                El enlace duró {{ Verificacion::VIGENCIA_CORREO_HORAS }} horas y ya venció. Regístrate otra vez o escríbenos a
                <a href="mailto:{{ $contacto }}" class="font-medium underline underline-offset-2">{{ $contacto }}</a>.
            </x-palette-receipt.nota>

        @elseif ($estado === 'enlace-invalido')
            <x-palette-receipt.nota variante="aviso">
                Revisa que hayas copiado la dirección completa del correo. Si sigue sin abrir, escríbenos a
                <a href="mailto:{{ $contacto }}" class="font-medium underline underline-offset-2">{{ $contacto }}</a>.
            </x-palette-receipt.nota>

        @else
            <div class="flex flex-col gap-5">
                @if (session('constructores.info'))
                    <x-palette-receipt.nota variante="exito">{{ session('constructores.info') }}</x-palette-receipt.nota>
                @endif

                <p class="text-grafito/85">
                    Recibimos tu registro. Falta verificar tu correo y tu celular; cada uno tiene su propio código.
                </p>

                @foreach (['correo', 'telefono'] as $medio)
                    <x-palette-receipt.tarjeta :troquel="false">
                        <div class="flex flex-col gap-4">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="text-lg font-bold tracking-tight">{{ $titulos[$medio] }}</h3>
                                <span class="cifra flex-none px-2 py-0.5 text-[0.6875rem] font-semibold uppercase tracking-[0.08em] {{ $chips[$verificado[$medio] ? 'si' : 'no'] }}">
                                    {{ $verificado[$medio] ? 'Verificado' : 'Pendiente' }}
                                </span>
                            </div>

                            @if ($verificado[$medio])
                                <p class="text-sm text-grafito/75">{{ $medio === 'correo' ? 'Tu correo quedó verificado.' : 'Tu celular quedó verificado.' }}</p>
                            @else
                                @if (! ($enviados[$medio] ?? true))
                                    <x-palette-receipt.nota variante="aviso">
                                        No pudimos mandarte el código {{ $medio === 'correo' ? 'por correo' : 'por SMS' }}.
                                        Toca «Mandar otro código»; si sigue sin llegar, escríbenos a
                                        <a href="mailto:{{ $contacto }}" class="font-medium underline underline-offset-2">{{ $contacto }}</a>.
                                    </x-palette-receipt.nota>
                                @elseif ($medio === 'correo')
                                    <p class="text-sm text-grafito/75">Te mandamos un código de 6 dígitos a {{ $destinos['correo'] }}. El correo trae además un botón que hace lo mismo.</p>
                                @else
                                    <p class="text-sm text-grafito/75">Te mandamos un código de 6 dígitos por SMS al celular con {{ $destinos['telefono'] }}.</p>
                                @endif

                                <form method="POST" action="{{ route('constructores.codigo', $medio) }}" class="flex flex-col gap-2" data-una-vez>
                                    @csrf
                                    <label for="codigo_{{ $medio }}" class="text-sm font-semibold">Código</label>
                                    <input type="text" id="codigo_{{ $medio }}" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000"
                                           class="{{ $entrada }} {{ $errors->has('codigo_'.$medio) ? 'border-sello' : 'border-linea' }}">
                                    @error('codigo_'.$medio)
                                        <p class="text-xs font-medium text-sello">{{ $message }}</p>
                                    @enderror
                                    <x-palette-receipt.boton type="submit" class="w-full min-h-12 sm:w-auto">Verificar</x-palette-receipt.boton>
                                </form>

                                <form method="POST" action="{{ route('constructores.reenviar', $medio) }}">
                                    @csrf
                                    <button type="submit" class="text-sm text-grafito/70 underline underline-offset-2 hover:text-tinta">Mandar otro código</button>
                                    @error('reenvio_'.$medio)
                                        <p class="mt-1 text-xs font-medium text-sello">{{ $message }}</p>
                                    @enderror
                                </form>
                            @endif
                        </div>
                    </x-palette-receipt.tarjeta>
                @endforeach
            </div>
        @endif
    </x-palette-receipt.seccion>
</x-layout.app>

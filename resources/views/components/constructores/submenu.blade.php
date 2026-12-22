{{-- El submenú de las páginas de constructores, pegado bajo el menú del sitio. --}}
@php
    $enlaces = [
        ['ruta' => 'constructores', 'etiqueta' => 'Inicio'],
        ['ruta' => 'constructores.solicitar', 'etiqueta' => 'Autorización de trabajo'],
        ['ruta' => 'constructores.maquinaria', 'etiqueta' => 'Acceso de maquinaria'],
        ['ruta' => 'constructores.solicitudes', 'etiqueta' => 'Solicitudes'],
    ];
@endphp

<nav aria-label="Secciones de constructores" class="border-b border-linea bg-papel-alto">
    <ul class="mx-auto flex w-full max-w-5xl flex-wrap gap-x-4 px-5 sm:gap-x-6 text-sm sm:px-8">
        @foreach ($enlaces as $enlace)
            @php $activo = request()->routeIs($enlace['ruta']); @endphp
            <li>
                <a href="{{ route($enlace['ruta']) }}" @if ($activo) aria-current="page" @endif
                   @class([
                       'inline-block border-b-2 py-2.5',
                       'border-tinta font-semibold text-tinta' => $activo,
                       'border-transparent text-grafito/75 hover:text-tinta' => ! $activo,
                   ])>{{ $enlace['etiqueta'] }}</a>
            </li>
        @endforeach

        @guest('constructores')
            <li class="ml-auto">
                <a href="{{ route('constructores.entrar') }}" class="inline-block border-b-2 border-transparent py-2.5 text-grafito/75 hover:text-tinta">Iniciar sesión</a>
            </li>
        @endguest

        @auth('constructores')
            <li class="ml-auto">
                <form method="POST" action="{{ route('constructores.salir') }}">
                    @csrf
                    <button type="submit" class="inline-block border-b-2 border-transparent py-2.5 text-grafito/75 hover:text-tinta">Cerrar sesión</button>
                </form>
            </li>
        @endauth
    </ul>
</nav>

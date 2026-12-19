{{--
    Quién cuida el fraccionamiento (URVA-79).

    Es la única página del sitio que publica datos personales de terceros
    —el nombre y la cara de quienes cuidan el acceso—, y de ahí salen casi todas sus reglas
    de redacción. Las tres que no se pueden deshacer sin volver a decidirlas:

    1. **No se imprime ningún horario.** Las horas están en la configuración
       porque sin ellas no se puede calcular quién está de guardia, pero no
       aparecen aquí, y tampoco la hora del relevo. Quien consulte unas cuantas
       veces una página que dice «hasta las 06:00» ya reconstruyó el rol completo,
       y es un puñado de personas cubriendo un acceso. Lo que se lee es el rótulo
       del turno.

    2. **No se publica la liga del grupo de WhatsApp.** Una liga de invitación
       es una credencial al portador: quien la tenga entra, desde donde sea y
       para siempre, y hay quien las cosecha de páginas públicas. La página
       nombra el grupo y manda con la Mesa Directiva a quien no esté en él.

    3. **Nombre de pila e inicial**, y la foto solo de quien aceptó que se
       publique. Sin foto se dibuja el monograma y la tarjeta no se ve
       incompleta: que alguien prefiera no salir no puede notarse como una falta.

    La página no advierte sobre impostores. Se evaluó un «si ves a alguien que no
    es ninguna de ellas, avisa» y se descartó: alarma más de lo que sirve.
--}}
<x-layout.app title="Vigilancia"
              descripcion="Quién hace la vigilancia de Vista Alta y quién está de guardia en este momento."
              :noindex="true">

    {{-- Lo único que cambia con el reloj, y lo único por lo que alguien vuelve. --}}
    <x-palette-receipt.seccion rotulo="Vigilancia" titulo="Quién cuida Vista Alta">
        <p class="text-grafito/85">
            El acceso está cuidado las 24 horas, los siete días de la semana. Estas son las personas que hacen
            la vigilancia del fraccionamiento, y quién está de guardia en este momento.
        </p>

        <x-palette-receipt.tarjeta class="mt-6" data-en-este-momento>
            {{-- La hora es la del acceso, no la del aparato de quien mira, y sale del servidor al cargar la página. --}}
            <x-palette-receipt.rotulo>En este momento · {{ $momento->format('H:i') }} h</x-palette-receipt.rotulo>

            @if ($deGuardia !== null)
                <div class="mt-5 flex flex-col items-center gap-5 text-center sm:flex-row sm:gap-7 sm:text-left">
                    <x-vigilancia.retrato :vigilante="$deGuardia" class="size-28" />

                    <div>
                        <p class="text-3xl font-bold leading-tight tracking-tight text-tinta sm:text-4xl">
                            {{ $deGuardia->nombre }}
                        </p>
                        <p class="cifra mt-1.5 text-[0.8125rem] uppercase tracking-[0.12em] text-grafito/70">
                            {{ $deGuardia->etiqueta }}
                        </p>
                    </div>
                </div>
            @else
                {{--
                    Hoy no puede pasar —los turnos cubren la semana entera
                    y hay una prueba que lo exige—, pero la configuración se llena
                    a mano. El día que alguien recorte un horario, la página dice
                    que no sabe en vez de inventar a alguien.
                --}}
                <p class="mt-5 text-grafito/85">
                    No tenemos registrado quién está de guardia en este momento. Si necesitas algo, escríbele a la Mesa
                    Directiva.
                </p>
            @endif
        </x-palette-receipt.tarjeta>
    </x-palette-receipt.seccion>

    <x-palette-receipt.seccion rotulo="Los vigilantes" titulo="Quiénes están y cuándo les toca">
        <p class="text-grafito/85">
            Entre todos se cubre la semana completa, sin horas descubiertas.
        </p>

        @php
            // Hasta cuatro por renglón, y si no caben en uno se reparten parejo:
            // cinco son tres y dos, seis son tres y tres, siete son cuatro y tres.
            $renglones = (int) ceil(count($vigilantes) / 4);
            $columnas = max(1, (int) ceil(count($vigilantes) / max(1, $renglones)));
        @endphp
        {{--
            Cada foto mide un cuarto del ancho, haya las que haya, y el renglón
            que trae menos se centra: así cinco son tres y dos sin que las del
            renglón corto salgan más grandes. `100cqw` es el ancho de este
            contenedor, porque el `<ul>` se angosta según las columnas.
        --}}
        <div class="@container mt-6">
            <ul class="mx-auto flex flex-wrap justify-center gap-4 md:max-w-[calc(var(--columnas)*(100cqw-3.75rem)/4+(var(--columnas)-1)*1.25rem)] md:gap-5"
                style="--columnas: {{ $columnas }}">
                @foreach ($vigilantes as $vigilante)
                    <li class="w-[calc((100%-1rem)/2)] text-center md:w-[calc((100cqw-3.75rem)/4)]">
                        <x-vigilancia.retrato :vigilante="$vigilante" class="aspect-square w-full text-2xl" />

                        <p class="mt-3.5 font-semibold text-tinta">{{ $vigilante->nombre }}</p>
                        @if (filled($vigilante->cargo))
                            <p class="mt-0.5 text-sm font-medium text-grafito">{{ $vigilante->cargo }}</p>
                        @endif
                        <p class="cifra mt-1 text-[0.6875rem] uppercase tracking-[0.1em] text-grafito/65">
                            {{ $vigilante->etiqueta }}
                        </p>

                        @if ($vigilante->incorporacion() !== null)
                            {{-- En un solo renglón: partido, el salto de línea se cuela a media frase. --}}
                            <p class="mt-2 text-xs text-grafito/60">Se incorporó el {{ $vigilante->incorporacion()->translatedFormat('j \d\e F \d\e Y') }}.</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </x-palette-receipt.seccion>

    <x-palette-receipt.seccion rotulo="Comentarios" titulo="Quedamos atentos">
        <div class="flex flex-col gap-4 text-grafito/85">
            <p>
                Lo que necesites reportarle al vigilante en turno se escribe en el grupo de WhatsApp de Colonos, que es
                por donde se les localiza a cualquier hora.
            </p>
            <p>
                Si todavía no formas parte del grupo, solicita tu incorporación a la Mesa Directiva. Aquí no se publica
                la liga de acceso: el grupo es de los colonos y se entra por invitación.
            </p>
            <p>
                Cualquier comentario sobre el servicio de vigilancia —o sobre este esquema— se recibe por la misma vía.
            </p>
        </div>
    </x-palette-receipt.seccion>
</x-layout.app>

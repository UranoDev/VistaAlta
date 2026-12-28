{{-- Los días que el constructor ya pidió, con su estado. `conTipo` cuando se mezclan trabajo y maquinaria. --}}
@props(['solicitadas', 'conTipo' => false])

@if ($solicitadas->isNotEmpty())
    <div {{ $attributes }}>
        <h3 class="text-lg font-bold tracking-tight">Días ya solicitados</h3>
        <ul class="mt-2 flex flex-col divide-y divide-linea border border-linea bg-papel-alto">
            @foreach ($solicitadas as $solicitud)
                <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 px-4 py-3 text-sm">
                    <span>
                        <span class="font-semibold">{{ \App\Support\Feriados::enLetra($solicitud->fecha) }}</span>
                        @php
                            $detalle = array_filter([$conTipo ? $solicitud->tipo->etiqueta() : null, $solicitud->direccion(), $solicitud->maquinaria]);
                        @endphp
                        @if ($detalle !== [])
                            <span class="text-grafito/80"> · {{ implode(' · ', $detalle) }}</span>
                        @endif
                    </span>
                    <span class="cifra text-[0.6875rem] font-semibold uppercase tracking-[0.08em]">{{ $solicitud->estado->etiqueta() }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif

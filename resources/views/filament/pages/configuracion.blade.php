<x-filament-panels::page>
    <form wire:submit="guardar">
        {{ $this->form }}

        <div style="margin-top: 1.5rem">
            <x-filament::button type="submit">Guardar</x-filament::button>
        </div>
    </form>

    @php $feriados = $this->feriados(); @endphp

    <x-filament::section heading="Días feriados" description="En los obligatorios no se permite ninguna actividad de obra. Generar un año permite que se pidan días de ese año.">
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: .75rem">
            <x-filament::input.wrapper style="width: 8rem">
                <x-filament::input.select wire:model.live="anio" aria-label="Año">
                    @foreach ($this->anios() as $opcion)
                        <option value="{{ $opcion }}">{{ $opcion }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>

            <x-filament::button wire:click="generarFeriados">Generar / actualizar días</x-filament::button>
        </div>

        @if ($feriados->isEmpty())
            <p style="margin-top: 1.5rem">Todavía no se generan los días de {{ $anio }}.</p>
        @else
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 20rem), 1fr)); gap: 1.5rem; margin-top: 1.5rem; align-items: start">
                @foreach (['Obligatorios' => true, 'Opcionales' => false] as $titulo => $obligatorio)
                    <div>
                        <h3 style="font-weight: 600">{{ $titulo }}</h3>
                        <ul>
                            @foreach ($feriados->where('obligatorio', $obligatorio) as $feriado)
                                <li wire:key="feriado-{{ $feriado->id }}" style="display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: .5rem 0; border-bottom: 1px solid rgb(128 128 128 / .2)">
                                    <span>
                                        <strong>{{ ucfirst($feriado->fecha->locale('es_MX')->isoFormat('ddd D [de] MMM')) }}</strong>
                                        · {{ $feriado->nombre }}
                                    </span>
                                    @if (! $obligatorio)
                                        <x-filament::button size="sm" color="gray" wire:click="moverFeriado({{ $feriado->id }}, true)">Hacer obligatorio</x-filament::button>
                                    @elseif ($feriado->movido)
                                        <x-filament::button size="sm" color="gray" wire:click="moverFeriado({{ $feriado->id }}, false)">Regresar a opcional</x-filament::button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>

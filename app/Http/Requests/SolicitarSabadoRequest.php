<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\Calle;
use App\Enums\TipoDeAutorizacion;
use App\Rules\DiaSolicitable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La solicitud de permiso para trabajar un sábado o un feriado opcional. La fecha
 * tiene que ser futura, de un año con feriados generados, y una que esta persona no haya pedido ya.
 */
class SolicitarSabadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('constructores') !== null;
    }

    public function tipo(): TipoDeAutorizacion
    {
        return $this->routeIs('constructores.maquinaria*') ? TipoDeAutorizacion::Maquinaria : TipoDeAutorizacion::Trabajo;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', new DiaSolicitable($this->user('constructores')->id, $this->tipo())],
            'maquinaria' => $this->tipo() === TipoDeAutorizacion::Maquinaria ? ['required', 'string', 'max:255'] : ['exclude'],
            'calle' => ['required', Rule::enum(Calle::class)],
            'numero' => ['required', 'string', 'max:60'],
            // Solo el permiso de trabajo lleva casilla.
            'acepto_condiciones' => $this->tipo() === TipoDeAutorizacion::Trabajo ? ['accepted'] : ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha.required' => 'Elige el día.',
            'calle.required' => 'Elige la calle.',
            'calle.Illuminate\\Validation\\Rules\\Enum' => 'Elige la calle.',
            'numero.required' => 'Escribe el número oficial o la manzana y el lote.',
            'maquinaria.required' => 'Escribe qué maquinaria va a entrar.',
            'fecha.date_format' => 'Elige el día.',
            'acepto_condiciones.accepted' => 'Marca esta casilla para enviar la solicitud.',
        ];
    }
}

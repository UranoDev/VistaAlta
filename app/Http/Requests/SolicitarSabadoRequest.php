<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\DiaSolicitable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * La solicitud de permiso para trabajar un sábado o un feriado opcional. La fecha
 * tiene que ser futura, de 2027 o antes, y una que esta persona no haya pedido ya.
 */
class SolicitarSabadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('constructores') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', new DiaSolicitable($this->user('constructores')->id)],
            'acepto_condiciones' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fecha.required' => 'Elige el día.',
            'fecha.date_format' => 'Elige el día.',
            'acepto_condiciones.accepted' => 'Marca esta casilla para enviar la solicitud.',
        ];
    }
}

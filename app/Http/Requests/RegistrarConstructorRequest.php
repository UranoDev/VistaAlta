<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Telefono;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * El formulario de registro de `/constructores`. El texto de los errores vive aquí,
 * como en el registro de propietarios: el sitio no trae archivos de idioma.
 */
class RegistrarConstructorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $datos = $this->all();

        if (isset($datos['telefono']) && is_string($datos['telefono'])) {
            $datos['telefono'] = Telefono::aDiezDigitos($datos['telefono']);
        }

        if (isset($datos['correo']) && is_string($datos['correo'])) {
            $datos['correo'] = mb_strtolower(trim($datos['correo']));
        }

        $this->replace($datos);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:255'],
            'apellido' => ['required', 'string', 'max:255'],
            'constructora' => ['nullable', 'string', 'max:255'],
            'telefono' => [
                'required', 'regex:/^\d{10}$/',
                Rule::unique('users', 'telefono')->whereNotNull('telefono_verificado_en'),
            ],
            // Un correo con cuenta no se vuelve a registrar, salvo que sea un
            // registro a medias: ese se reemplaza.
            'correo' => [
                'required', 'email:rfc', 'max:255',
                function (string $atributo, mixed $valor, Closure $falla): void {
                    $cuenta = User::query()->where('email', $valor)->first();

                    if ($cuenta !== null && ! $cuenta->esRegistroPendiente()) {
                        $falla('Ese correo ya está registrado. Entra con tu correo o pide a la Administración que te agregue como constructor.');
                    }
                },
            ],
            'declaro_constructor' => ['accepted'],
            'acepto_aviso' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Falta este dato.',
            'max' => 'Es demasiado largo.',
            'email' => 'Escribe un correo válido, como nombre@correo.com.',
            'telefono.regex' => 'Escribe el celular a 10 dígitos.',
            'telefono.unique' => 'Ese celular ya está registrado. Entra con tu correo.',
            'declaro_constructor.accepted' => 'Marca esta casilla para registrarte.',
            'acepto_aviso.accepted' => 'Marca esta casilla para registrarte.',
        ];
    }

    /**
     * Lo que se guarda, ya normalizado.
     *
     * @return array<string, mixed>
     */
    public function datos(): array
    {
        $datos = $this->validated();

        return [
            'name' => trim($datos['nombre']),
            'apellido' => trim($datos['apellido']),
            'constructora' => filled($datos['constructora'] ?? null) ? trim($datos['constructora']) : null,
            'telefono' => $datos['telefono'],
            'email' => $datos['correo'],
            'declaro_constructor_en' => now(),
            'aceptado_en' => now(),
            'aviso_version' => (string) config('contenido.legal.actualizado_en'),
        ];
    }
}

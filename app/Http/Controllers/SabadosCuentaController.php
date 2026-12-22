<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Exceptions\LimiteDeEnvioDeOtpExcedido;
use App\Http\Requests\RegistrarConstructorRequest;
use App\Mail\AvisoDeSabados;
use App\Models\User;
use App\Support\Registro\ConfirmacionDelRegistro;
use App\Support\Sabados\AccesoDeConstructores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * La cuenta de quien pide permisos en `/constructores`: el registro con la verificación
 * del correo y del celular, y la entrada con un código que llega al correo.
 *
 * Reusa `ConfirmacionDelRegistro` (el mismo código y enlace por correo y el mismo
 * SMS del registro de propietarios). Al quedar verificados los dos medios, la
 * cuenta se activa sola, se le avisa a la Administración y se abre la sesión.
 * El registro pendiente se recuerda en la sesión, no en la dirección.
 */
class SabadosCuentaController extends Controller
{
    private const TRAMPA = 'sitio_web';

    private const PENDIENTE = 'constructores.pendiente';

    private const ENVIADOS = 'constructores.enviados';

    private const CORREO_DE_ACCESO = 'constructores.acceso.correo';

    public function __construct(
        private readonly ConfirmacionDelRegistro $confirmacion,
        private readonly AccesoDeConstructores $acceso,
    ) {}

    public function registro(): View
    {
        return view('pages.constructores-registro');
    }

    public function registrar(RegistrarConstructorRequest $peticion): RedirectResponse
    {
        // A un robot se le contesta como si hubiera funcionado.
        if (filled($peticion->input(self::TRAMPA))) {
            $peticion->session()->put([self::PENDIENTE => 0, self::ENVIADOS => ['correo' => true, 'telefono' => true]]);

            return redirect()->route('constructores.confirmar');
        }

        $datos = $peticion->datos();

        // La validación ya descartó las cuentas; lo que quede con ese correo es un
        // registro a medias y este lo reemplaza.
        User::query()->where('email', $datos['email'])->first()?->delete();

        // Nadie conoce la contraseña: el constructor entra con un código al correo.
        $usuario = User::query()->create([...$datos, 'password' => Str::random(40)]);
        $usuario->assignRole(Rol::Constructor->value);

        $peticion->session()->put([
            self::PENDIENTE => $usuario->id,
            self::ENVIADOS => $this->confirmacion->emitir($usuario),
        ]);

        return redirect()->route('constructores.confirmar');
    }

    public function confirmar(Request $peticion): View|RedirectResponse
    {
        $id = $peticion->session()->get(self::PENDIENTE);

        if ($id === null) {
            return redirect()->route('constructores.registro');
        }

        $usuario = $id === 0 ? null : User::query()->find($id);

        if ($id !== 0 && $usuario === null) {
            return $this->sinRegistroPendiente();
        }

        if ($usuario?->estaVerificado()) {
            return $this->activar($peticion, $usuario);
        }

        return view('pages.constructores-confirmar', [
            'estado' => 'pendiente',
            'verificado' => [
                'correo' => $usuario?->correoVerificado() ?? false,
                'telefono' => $usuario?->telefonoVerificado() ?? false,
            ],
            'enviados' => $peticion->session()->get(self::ENVIADOS, ['correo' => true, 'telefono' => true]),
            'destinos' => $usuario ? [
                'correo' => mb_substr(explode('@', $usuario->email)[0], 0, 2).'***@'.(explode('@', $usuario->email)[1] ?? ''),
                'telefono' => 'terminación '.substr($usuario->telefono, -4),
            ] : ['correo' => null, 'telefono' => null],
        ]);
    }

    public function validarCodigo(Request $peticion, string $canal): RedirectResponse
    {
        $validador = Validator::make($peticion->all(), ['codigo' => ['required', 'digits:6']], [
            'codigo.required' => 'Escribe el código de 6 dígitos.',
            'codigo.digits' => 'El código tiene 6 dígitos.',
        ]);

        if ($validador->fails()) {
            return redirect()->route('constructores.confirmar')->withErrors(["codigo_{$canal}" => $validador->errors()->first('codigo')]);
        }

        $usuario = $this->pendiente($peticion);

        if ($usuario === null) {
            return $this->sinRegistroPendiente();
        }

        $codigo = (string) $validador->validated()['codigo'];

        $bien = $canal === 'correo'
            ? $this->confirmacion->verificarCorreoConCodigo($usuario, $codigo)
            : $this->confirmacion->verificarTelefonoConCodigo($usuario, $codigo);

        if (! $bien) {
            return redirect()->route('constructores.confirmar')->withErrors([
                "codigo_{$canal}" => 'El código es incorrecto o ya venció. Si ya lo intentaste varias veces, pide uno nuevo.',
            ]);
        }

        return redirect()->route('constructores.confirmar');
    }

    public function reenviar(Request $peticion, string $canal): RedirectResponse
    {
        $usuario = $this->pendiente($peticion);

        if ($usuario === null) {
            return $this->sinRegistroPendiente();
        }

        $yaVerificado = $canal === 'correo' ? $usuario->emailVerificado() : $usuario->telefonoVerificado();

        if ($yaVerificado) {
            return redirect()->route('constructores.confirmar');
        }

        $espera = $this->confirmacion->esperaParaReenviar($usuario, $canal);

        if ($espera > 0) {
            return redirect()->route('constructores.confirmar')
                ->withErrors(["reenvio_{$canal}" => "Espera {$espera} segundos para pedir otro código."]);
        }

        try {
            $salio = $canal === 'correo'
                ? $this->confirmacion->emitirCorreo($usuario)
                : $this->confirmacion->emitirTelefono($usuario);
        } catch (LimiteDeEnvioDeOtpExcedido $e) {
            $minutos = max(1, (int) ceil($e->segundosRestantes / 60));

            return redirect()->route('constructores.confirmar')
                ->withErrors(["reenvio_{$canal}" => "Pediste demasiados códigos. Intenta de nuevo en {$minutos} minutos."]);
        }

        $peticion->session()->put(self::ENVIADOS, [...$peticion->session()->get(self::ENVIADOS, []), $canal => $salio]);

        return redirect()->route('constructores.confirmar')->with(
            'constructores.info',
            $canal === 'correo'
                ? 'Te mandamos un código nuevo por correo. El anterior ya no sirve.'
                : 'Te mandamos un código nuevo por SMS. El anterior ya no sirve.',
        );
    }

    /**
     * La página del enlace del correo. No verifica: muestra un botón, porque los
     * antivirus abren cada enlace de un mensaje.
     */
    public function enlace(User $usuario, string $token): View|Response
    {
        if (! $this->confirmacion->enlaceCorresponde($usuario, $token)) {
            return response()->view('pages.constructores-confirmar', ['estado' => 'enlace-invalido'], 404);
        }

        if ($usuario->emailVerificado()) {
            return response()->view('pages.constructores-confirmar', ['estado' => 'enlace', 'accion' => route('constructores.enlace.confirmar', ['constructor' => $usuario->id, 'token' => $token])]);
        }

        if ($usuario->emailVencido()) {
            return response()->view('pages.constructores-confirmar', ['estado' => 'enlace-vencido']);
        }

        return response()->view('pages.constructores-confirmar', [
            'estado' => 'enlace',
            'accion' => route('constructores.enlace.confirmar', ['constructor' => $usuario->id, 'token' => $token]),
        ]);
    }

    public function confirmarEnlace(Request $peticion, User $usuario, string $token): RedirectResponse
    {
        if (! $this->confirmacion->verificarCorreoConEnlace($usuario, $token)) {
            return redirect()->route('constructores.enlace', ['constructor' => $usuario->id, 'token' => $token]);
        }

        // Quien tocó el enlace controla ese correo: se le abre este registro para
        // que siga con el celular, aunque haya llegado desde otro aparato.
        $peticion->session()->put([
            self::PENDIENTE => $usuario->id,
            self::ENVIADOS => ['correo' => true, 'telefono' => true],
        ]);

        return redirect()->route('constructores.confirmar');
    }

    public function entrar(): View
    {
        return view('pages.constructores-entrar', ['estado' => 'correo']);
    }

    public function pedirCodigo(Request $peticion): RedirectResponse
    {
        $datos = $peticion->validate(
            ['correo' => ['required', 'email:rfc', 'max:255']],
            ['correo.required' => 'Escribe tu correo.', 'correo.email' => 'Escribe un correo válido, como nombre@correo.com.'],
        );

        $correo = mb_strtolower(trim($datos['correo']));
        $usuario = $this->cuentaDeConstructor($correo);

        // Se contesta igual exista o no la cuenta: no se enseña qué correos están registrados.
        if ($usuario !== null && $this->acceso->espera($usuario) === 0) {
            $this->acceso->enviarCodigo($usuario);
        }

        $peticion->session()->put(self::CORREO_DE_ACCESO, $correo);

        return redirect()->route('constructores.entrar.codigo');
    }

    public function codigo(Request $peticion): View|RedirectResponse
    {
        $correo = $peticion->session()->get(self::CORREO_DE_ACCESO);

        if ($correo === null) {
            return redirect()->route('constructores.entrar');
        }

        return view('pages.constructores-entrar', ['estado' => 'codigo', 'correo' => $correo]);
    }

    public function verificarAcceso(Request $peticion): RedirectResponse
    {
        $correo = $peticion->session()->get(self::CORREO_DE_ACCESO);

        if ($correo === null) {
            return redirect()->route('constructores.entrar');
        }

        $peticion->validate(
            ['codigo' => ['required', 'digits:6']],
            ['codigo.required' => 'Escribe el código de 6 dígitos.', 'codigo.digits' => 'El código tiene 6 dígitos.'],
        );

        $usuario = $this->cuentaDeConstructor($correo);

        if ($usuario === null || ! $this->acceso->codigoCorrecto($usuario, (string) $peticion->input('codigo'))) {
            return redirect()->route('constructores.entrar.codigo')
                ->withErrors(['codigo' => 'El código es incorrecto o ya venció. Si no tienes cuenta, regístrate.']);
        }

        $peticion->session()->forget(self::CORREO_DE_ACCESO);
        $this->acceso->iniciarSesion($usuario);

        return redirect()->intended(route('constructores'));
    }

    public function reenviarAcceso(Request $peticion): RedirectResponse
    {
        $correo = $peticion->session()->get(self::CORREO_DE_ACCESO);

        if ($correo === null) {
            return redirect()->route('constructores.entrar');
        }

        $usuario = $this->cuentaDeConstructor($correo);

        if ($usuario !== null) {
            $espera = $this->acceso->espera($usuario);

            if ($espera > 0) {
                return redirect()->route('constructores.entrar.codigo')->withErrors(['reenvio' => "Espera {$espera} segundos para pedir otro código."]);
            }

            $this->acceso->enviarCodigo($usuario);
        }

        return redirect()->route('constructores.entrar.codigo')->with('constructores.info', 'Si el correo tiene cuenta, te mandamos un código nuevo. El anterior ya no sirve.');
    }

    public function salir(Request $peticion): RedirectResponse
    {
        Auth::guard('constructores')->logout();
        $peticion->session()->regenerateToken();

        return redirect()->route('constructores');
    }

    /**
     * Con correo y celular verificados la cuenta queda activa: se avisa a la
     * Administración (una sola vez) y se abre la sesión de 30 días.
     */
    private function activar(Request $peticion, User $usuario): RedirectResponse
    {
        if ($usuario->avisado_en === null) {
            $usuario->forceFill(['avisado_en' => now()])->save();

            try {
                Mail::to(config('contenido.correo_contacto'))->send(new AvisoDeSabados(
                    asunto: 'Nuevo registro de constructor: '.$usuario->nombreCompleto(),
                    saludo: 'Se registró un constructor.',
                    lineas: [
                        $usuario->nombreCompleto().($usuario->constructora ? ' ('.$usuario->constructora.')' : '').'.',
                        'Celular: '.$usuario->telefono.'. Correo: '.$usuario->email.'.',
                        'Se declara propietario y constructor. Correo y celular verificados.',
                    ],
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        $peticion->session()->forget([self::PENDIENTE, self::ENVIADOS]);
        $this->acceso->iniciarSesion($usuario);

        return redirect()->route('constructores')->with('constructores.info', 'Tu registro quedó listo. Ya puedes pedir permiso para trabajar en sábado.');
    }

    /** La cuenta de ese correo, si puede entrar como constructor. */
    private function cuentaDeConstructor(string $correo): ?User
    {
        $usuario = User::query()->where('email', $correo)->first();

        return $usuario?->puedeEntrarComoConstructor() ? $usuario : null;
    }

    private function sinRegistroPendiente(): RedirectResponse
    {
        return redirect()->route('constructores.registro')
            ->with('constructores.aviso', 'No encontramos tu registro: se borró o tu sesión venció. Llena el formulario otra vez.');
    }

    private function pendiente(Request $peticion): ?User
    {
        $id = $peticion->session()->get(self::PENDIENTE);

        return $id ? User::query()->find($id) : null;
    }
}

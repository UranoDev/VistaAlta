<?php

use App\Http\Controllers\ActividadesController;
use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\ConvivenciaController;
use App\Http\Controllers\EnlaceDeAutorizacionController;
use App\Http\Controllers\PropuestaController;
use App\Http\Controllers\RegistroDePropietariosController;
use App\Http\Controllers\ReporteFinancieroController;
use App\Http\Controllers\SabadosController;
use App\Http\Controllers\SabadosCuentaController;
use App\Http\Controllers\ValidarCartaController;
use App\Http\Controllers\VigilanciaController;
use App\Http\Middleware\SoloConstructores;
use Illuminate\Support\Facades\Route;

/*
 * La raíz ya no sirve la Propuesta: manda al Reporte financiero (URVA-95). Lo
 * primero que se le pone enfrente a la Asamblea es la cuenta del mes.
 *
 * Va con **301 y no con un alias** que sirva la misma página en las dos
 * direcciones. La dirección de la raíz anduvo circulando entre los Colonos, así
 * que quien la tenga guardada tiene que terminar viendo la dirección buena en
 * la barra —no una copia de la página bajo otra URL—, y los buscadores tienen
 * que consolidar en `/reporte-financiero` en vez de repartir entre dos
 * direcciones lo que vale una. El `<link rel="canonical">` del Reporte
 * financiero resuelve el otro empate, el del mes vigente contra su URL con
 * fecha; éste no lo necesita, porque la raíz no llega a pintar nada.
 */
Route::permanentRedirect('/', '/reporte-financiero');

/*
 * Las páginas públicas del sitio. Todas de lectura y sin autenticación: el
 * único lugar que la pide es el panel de la Mesa Directiva.
 *
 * El orden de abajo es el del menú (`encabezado.blade.php`), y ya no es el de
 * la rendición de cuentas: la Propuesta bajó de primera a penúltima el día que
 * dejó la raíz. Demanda conserva el final porque no respalda nada —pide algo, y
 * entrar por ahí dejaría la petición antes que el asunto—; es estática, así que
 * no lleva controlador.
 *
 * Vigilancia sí lo lleva aunque tampoco toque la base: no es estática, contesta
 * según el reloj del acceso, y a las 22:00 dice algo distinto que a las 21:59.
 *
 * Administración entró después de Vigilancia y hace juego con ella —una dice
 * quién cuida el acceso y la otra quiénes ocupan los cargos—, así que va a su
 * lado y no al final. También lleva controlador, por otra razón: no cambia con
 * el reloj, pero arma los siete integrantes desde `config/contenido.php` y ese
 * armado no va dentro del blade.
 *
 * Convivencia entró tercera (URVA-97) y es la única de las seis que además
 * sirve páginas debajo de sí — un post por dirección, más abajo en este archivo.
 */
Route::get('/reporte-financiero', [ReporteFinancieroController::class, 'index'])->name('reporte-financiero');
Route::get('/actividades', [ActividadesController::class, 'index'])->name('actividades');
Route::get('/convivencia', [ConvivenciaController::class, 'index'])->name('convivencia');
Route::get('/vigilancia', [VigilanciaController::class, 'index'])->name('vigilancia');
Route::get('/administracion', [AdministracionController::class, 'index'])->name('administracion');
Route::get('/propuesta', [PropuestaController::class, 'index'])->name('propuesta');
Route::view('/demanda', 'pages.demanda')->name('demanda');

/*
 * Cada mes ya rendido conserva su propia dirección, para que la rendición de
 * cuentas se pueda consultar hacia atrás (docs/adr/0005). La restricción a
 * `AAAA-MM` no es cosmética: sin ella, el parámetro se tragaría cualquier ruta
 * hermana que se agregue después bajo `/reporte-financiero/`.
 */
Route::get('/reporte-financiero/{mes}', [ReporteFinancieroController::class, 'mes'])
    ->where('mes', '[0-9]{4}-[0-9]{2}')
    ->name('reporte-financiero.mes');

/*
 * Cada post de Convivencia en su propia dirección, para que se pueda pegar el
 * enlace de uno solo en el grupo de vecinos. El post se resuelve por `slug` y
 * no por `id`: la dirección dice de qué se trata antes de abrirla.
 *
 * El campo del binding se declara aquí —`{post:slug}`— y no con un
 * `getRouteKeyName()` en el modelo, que lo volvería la llave también de las
 * rutas del panel: la pantalla de edición quedaría colgando del campo que esa
 * pantalla existe para cambiar.
 *
 * La restricción del parámetro es del mismo tipo que la de `{mes}` de arriba y
 * está por lo mismo: sin ella, `{post}` se tragaría cualquier ruta hermana que
 * se agregue después bajo `/convivencia/`. El patrón es el de un slug —minúsculas,
 * dígitos y guiones—, que es lo que el panel valida al capturarlo.
 */
Route::get('/convivencia/{post:slug}', [ConvivenciaController::class, 'post'])
    ->where('post', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('convivencia.post');

/*
 * Dejar un Comentario sobre la Propuesta: primero el OTP que valida el
 * teléfono, luego el comentario. Las cuatro rechazan si la Recepción de
 * comentarios está cerrada, y también si la Vía de recepción está en WhatsApp
 * —el sitio deja de ser por donde se reciben, y son rutas públicas: esconder el
 * formulario no las apaga—.
 */
Route::post('/comentarios/codigo', [PropuestaController::class, 'enviarOtp'])->name('comentarios.codigo');
Route::post('/comentarios/validar', [PropuestaController::class, 'verificarOtp'])->name('comentarios.validar');
Route::post('/comentarios/cambiar-telefono', [PropuestaController::class, 'cambiarTelefono'])->name('comentarios.cambiar-telefono');
Route::post('/comentarios', [PropuestaController::class, 'store'])->name('comentarios.store');

/*
 * El registro de propietarios para el sistema automatizado de pagos. Se comparte como
 * enlace y no está en el menú: es para quien lo recibe, no para quien navega el
 * sitio. El POST lleva tope por IP —10 por hora— porque es público y escribe en
 * la base; el límite es holgado a propósito, porque en una misma red del
 * fraccionamiento varias familias pueden registrarse desde el mismo celular.
 */
Route::get('/registro', [RegistroDePropietariosController::class, 'create'])->name('registro');
Route::post('/registro', [RegistroDePropietariosController::class, 'store'])
    ->middleware('throttle:10,60')
    ->name('registro.store');

/*
 * Las dos verificaciones del registro, cada una por su lado: el código del correo
 * (que trae además un enlace) y el código del SMS. `{canal}` es `correo` o
 * `telefono`; los dos códigos se escriben en `/registro/confirmar`, que recuerda
 * el registro por la sesión. El enlace del correo lleva el registro y su token en
 * la dirección y funciona desde cualquier aparato.
 *
 * El enlace tiene dos rutas a propósito: el GET solo muestra un botón y el POST
 * verifica. Un GET que verificara lo activarían los antivirus que abren los
 * enlaces del correo. Los topes cubren a quien adivina códigos (solo hay un
 * millón) y a quien usa el reenvío para mandar correos y SMS a otros; el SMS
 * además tiene su propio tope por teléfono y por IP (`LimiteDeEnvioDeOtp`).
 */
Route::get('/registro/confirmar', [RegistroDePropietariosController::class, 'confirmar'])->name('registro.confirmar');
Route::post('/registro/confirmar/{canal}/codigo', [RegistroDePropietariosController::class, 'validarCodigo'])
    ->where('canal', 'correo|telefono')
    ->middleware('throttle:20,10')
    ->name('registro.codigo');
Route::post('/registro/confirmar/{canal}/reenviar', [RegistroDePropietariosController::class, 'reenviar'])
    ->where('canal', 'correo|telefono')
    ->middleware('throttle:5,10')
    ->name('registro.reenviar');
Route::get('/registro/confirmar/{registro}/{token}', [RegistroDePropietariosController::class, 'enlace'])
    ->where(['registro' => '[0-9]+', 'token' => '[A-Za-z0-9]{40}'])
    ->name('registro.enlace');
Route::post('/registro/confirmar/{registro}/{token}', [RegistroDePropietariosController::class, 'confirmarEnlace'])
    ->where(['registro' => '[0-9]+', 'token' => '[A-Za-z0-9]{40}'])
    ->middleware('throttle:20,10')
    ->name('registro.enlace.confirmar');
// El enlace que la Administración manda por SMS; corto para que quepa en un mensaje.
Route::get('/c/{registro}/{token}', [RegistroDePropietariosController::class, 'celular'])
    ->where(['registro' => '[0-9]+', 'token' => '[A-Za-z0-9]{20}'])
    ->middleware('throttle:60,10')
    ->name('registro.celular');
Route::post('/c/{registro}/{token}', [RegistroDePropietariosController::class, 'confirmarCelular'])
    ->where(['registro' => '[0-9]+', 'token' => '[A-Za-z0-9]{20}'])
    ->middleware('throttle:20,10')
    ->name('registro.celular.confirmar');

/*
 * Autorización de trabajo en sábado. Se comparte como enlace y no está en el menú.
 * La página lista los feriados de 2027 y lleva a registrarse, entrar y pedir permiso;
 * solo el formulario de solicitud pide sesión (guard `constructores`, 30 días).
 *
 * El registro verifica correo y celular como el de propietarios (mismos topes),
 * y la entrada es con un código que llega al correo. Todas las rutas que escriben
 * llevan tope por IP porque son públicas.
 */
Route::get('/constructores', [SabadosController::class, 'index'])->name('constructores');

Route::get('/constructores/registro', [SabadosCuentaController::class, 'registro'])->name('constructores.registro');
Route::post('/constructores/registro', [SabadosCuentaController::class, 'registrar'])
    ->middleware('throttle:10,60')
    ->name('constructores.registro.store');
Route::get('/constructores/registro/confirmar', [SabadosCuentaController::class, 'confirmar'])->name('constructores.confirmar');
Route::post('/constructores/registro/confirmar/{canal}/codigo', [SabadosCuentaController::class, 'validarCodigo'])
    ->where('canal', 'correo|telefono')
    ->middleware('throttle:20,10')
    ->name('constructores.codigo');
Route::post('/constructores/registro/confirmar/{canal}/reenviar', [SabadosCuentaController::class, 'reenviar'])
    ->where('canal', 'correo|telefono')
    ->middleware('throttle:5,10')
    ->name('constructores.reenviar');
Route::get('/constructores/registro/confirmar/{usuario}/{token}', [SabadosCuentaController::class, 'enlace'])
    ->where(['usuario' => '[0-9]+', 'token' => '[A-Za-z0-9]{40}'])
    ->name('constructores.enlace');
Route::post('/constructores/registro/confirmar/{usuario}/{token}', [SabadosCuentaController::class, 'confirmarEnlace'])
    ->where(['usuario' => '[0-9]+', 'token' => '[A-Za-z0-9]{40}'])
    ->middleware('throttle:20,10')
    ->name('constructores.enlace.confirmar');

Route::get('/constructores/entrar', [SabadosCuentaController::class, 'entrar'])->name('constructores.entrar');
Route::post('/constructores/entrar', [SabadosCuentaController::class, 'pedirCodigo'])
    ->middleware('throttle:10,10')
    ->name('constructores.entrar.correo');
Route::get('/constructores/entrar/codigo', [SabadosCuentaController::class, 'codigo'])->name('constructores.entrar.codigo');
Route::post('/constructores/entrar/codigo', [SabadosCuentaController::class, 'verificarAcceso'])
    ->middleware('throttle:20,10')
    ->name('constructores.entrar.verificar');
Route::post('/constructores/entrar/reenviar', [SabadosCuentaController::class, 'reenviarAcceso'])
    ->middleware('throttle:5,10')
    ->name('constructores.entrar.reenviar');
Route::post('/constructores/salir', [SabadosCuentaController::class, 'salir'])->name('constructores.salir');

// Validación de una Carta de No Adeudo: el destino del QR, o folio y final del sello.
Route::get('/validar', [ValidarCartaController::class, 'formulario'])->name('validar');
Route::post('/validar', [ValidarCartaController::class, 'buscar'])->middleware('throttle:10,10')->name('validar.buscar');
Route::get('/validar/{codigo}', [ValidarCartaController::class, 'ver'])
    ->where('codigo', '[A-Za-z0-9]{32}')
    ->middleware('throttle:60,10')
    ->name('validar.carta');
Route::get('/validar/{codigo}/pdf', [ValidarCartaController::class, 'pdf'])
    ->where('codigo', '[A-Za-z0-9]{32}')
    ->middleware('throttle:20,10')
    ->name('validar.pdf');

// El enlace del SMS a la Administración: dura una hora y autoriza sin sesión.
Route::get('/a/{token}', [EnlaceDeAutorizacionController::class, 'mostrar'])
    ->where('token', '[A-Za-z0-9]{20}')
    ->middleware('throttle:30,10')
    ->name('autorizar.enlace');
Route::post('/a/{token}', [EnlaceDeAutorizacionController::class, 'autorizar'])
    ->where('token', '[A-Za-z0-9]{20}')
    ->middleware('throttle:30,10')
    ->name('autorizar.enlace.confirmar');

// La lista de solicitudes es pública: fecha, nombre, constructora y estado.
Route::get('/constructores/solicitudes', [SabadosController::class, 'solicitudes'])->name('constructores.solicitudes');

// Autorizar desde la lista pide la sesión del panel (guard `web`), no la del constructor.
Route::post('/constructores/solicitudes/{autorizacion}/autorizar', [SabadosController::class, 'autorizar'])
    ->middleware(['auth:web', 'role:admin,web'])
    ->name('constructores.solicitudes.autorizar');

Route::middleware(['auth:constructores', SoloConstructores::class])->group(function (): void {
    Route::get('/constructores/solicitar', [SabadosController::class, 'crear'])->name('constructores.solicitar');
    Route::post('/constructores/solicitar', [SabadosController::class, 'guardar'])
        ->middleware('throttle:20,60')
        ->name('constructores.solicitar.store');
    Route::get('/constructores/maquinaria', [SabadosController::class, 'crear'])->name('constructores.maquinaria');
    Route::post('/constructores/maquinaria', [SabadosController::class, 'guardar'])
        ->middleware('throttle:20,60')
        ->name('constructores.maquinaria.store');
});

/*
 * Las dos páginas legales. Estáticas, así que tampoco llevan controlador.
 * Conservan las URLs que tenían en nvavista —que son además las que el propio
 * Aviso cita en su sección 8— y se enlazan desde el pie, no desde el menú: ahí
 * arriba va lo que se le pide a la Asamblea que lea.
 */
Route::view('/aviso-de-privacidad', 'pages.privacidad')->name('privacidad');
Route::view('/terminos-de-servicio', 'pages.terminos')->name('terminos');

/*
 * Referencia del sistema visual "Palette Receipt". Es una herramienta de construcción, no
 * una página del sitio: no se sirve en producción.
 */
if (! app()->isProduction()) {
    Route::view('/sistema-visual', 'pages.sistema-visual')->name('sistema-visual');
}

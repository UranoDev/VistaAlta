<?php

declare(strict_types=1);

namespace Tests\Feature\Constructores;

use App\Enums\EstadoDeAutorizacion;
use App\Filament\Pages\Configuracion;
use App\Filament\Resources\AutorizacionesDeSabado\Pages\ListAutorizacionesDeSabado;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use App\Mail\AvisoDeSabados;
use App\Mail\ConfirmacionDeRegistro;
use App\Models\Ajuste;
use App\Models\AutorizacionDeSabado;
use App\Models\Feriado;
use App\Models\User;
use App\Support\CalendarioDeFeriados;
use App\Support\Feriados;
use App\Enums\TipoDeAutorizacion;
use App\Support\Sabados\Horario;
use App\Support\Otp\ArrayOtpSender;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * `/constructores`: feriados, registro con verificación, entrada con código y
 * solicitud de permiso para trabajar en sábado.
 */
class ConstructoresTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ArrayOtpSender::$enviados = [];
        Mail::fake();
        $this->travelTo('2026-12-18 10:00:00');
    }

    /**
     * @return array<string, mixed>
     */
    private function envio(array $cambios = []): array
    {
        return [
            'nombre' => 'Luis',
            'apellido' => 'Constructor',
            'constructora' => 'Obras del Valle',
            'telefono' => '55 1234 5678',
            'correo' => 'Luis@Correo.com',
            'declaro_constructor' => '1',
            'acepto_aviso' => '1',
            ...$cambios,
        ];
    }

    public function test_la_pagina_lista_los_feriados_y_la_leyenda(): void
    {
        $this->get('/constructores')
            ->assertOk()
            ->assertSeeInOrder(['Días feriados de 2027', 'Día del Trabajo', 'Solicitar acceso en sábado', 'Solicitar acceso de maquinaria'])
            ->assertDontSee('Registrarme')
            ->assertSee('ninguna actividad')
            ->assertDontSee('Opcionales')
            ->assertDontSee('Jueves Santo');
    }

    public function test_el_registro_guarda_al_constructor_con_su_declaracion(): void
    {
        $this->post('/constructores/registro', $this->envio())->assertRedirect('/constructores/registro/confirmar');

        $c = User::query()->firstOrFail();
        $this->assertSame('Luis', $c->name);
        $this->assertSame('Constructor', $c->apellido);
        $this->assertSame(['constructor'], $c->getRoleNames()->all());
        $this->assertNotNull($c->declaro_constructor_en);
        $this->assertSame('5512345678', $c->telefono);
        $this->assertSame('luis@correo.com', $c->email);
        $this->assertSame('Obras del Valle', $c->constructora);
        Mail::assertSent(ConfirmacionDeRegistro::class, fn ($m) => $m->hasTo('luis@correo.com'));
        $this->assertNotNull(ArrayOtpSender::ultimoCodigoPara('5512345678'));
    }

    public function test_el_registro_exige_declararse_propietario_y_constructor(): void
    {
        $this->post('/constructores/registro', $this->envio(['declaro_constructor' => '']))
            ->assertSessionHasErrors('declaro_constructor');

        $this->assertSame(0, User::query()->count());
    }

    public function test_la_constructora_es_opcional_pero_celular_y_correo_no(): void
    {
        $this->post('/constructores/registro', $this->envio(['constructora' => '']))->assertSessionHasNoErrors();
        $this->assertNull(User::query()->first()->constructora);

        $this->post('/constructores/registro', $this->envio(['telefono' => '', 'correo' => '']))
            ->assertSessionHasErrors(['telefono', 'correo']);

        $this->post('/constructores/registro', $this->envio(['apellido' => '']))
            ->assertSessionHasErrors('apellido');
    }

    public function test_al_verificar_los_dos_medios_se_activa_se_avisa_y_abre_sesion(): void
    {
        $this->post('/constructores/registro', $this->envio());
        $c = User::query()->firstOrFail();
        $c->forceFill([
            'correo_codigo_hash' => Hash::make('222222'),
            'telefono_codigo_hash' => Hash::make('111111'),
        ])->save();

        $this->post('/constructores/registro/confirmar/correo/codigo', ['codigo' => '222222']);
        $this->get('/constructores/registro/confirmar')->assertOk();
        Mail::assertNotSent(AvisoDeSabados::class);
        $this->assertGuest('constructores');

        $this->post('/constructores/registro/confirmar/telefono/codigo', ['codigo' => '111111']);
        $this->get('/constructores/registro/confirmar')->assertRedirect('/constructores');

        $this->assertAuthenticatedAs($c->fresh(), 'constructores');
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->hasTo('admon@vistaaltatx.com'));
        Mail::assertSentCount(2); // El correo de verificación y el aviso a la Administración.
    }

    public function test_la_sesion_dura_treinta_dias(): void
    {
        $c = User::factory()->constructor()->create();

        $this->post('/constructores/entrar', ['correo' => $c->email])->assertRedirect('/constructores/entrar/codigo');
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->codigo !== null && $m->hasTo($c->email));

        $c->forceFill(['acceso_codigo_hash' => Hash::make('333333'), 'acceso_expira_en' => now()->addMinutes(5)])->save();

        $respuesta = $this->post('/constructores/entrar/codigo', ['codigo' => '333333']);
        $respuesta->assertRedirect('/constructores');

        $recaller = collect($respuesta->headers->getCookies())->first(fn ($k) => str_starts_with($k->getName(), 'remember_constructores'));
        $this->assertNotNull($recaller);
        $this->assertEqualsWithDelta(30 * 24 * 3600, $recaller->getExpiresTime() - now()->timestamp, 5);
    }

    public function test_un_codigo_incorrecto_no_abre_sesion(): void
    {
        $c = User::factory()->constructor()->create();
        $c->forceFill(['acceso_codigo_hash' => Hash::make('333333'), 'acceso_expira_en' => now()->addMinutes(5)])->save();

        $this->withSession(['constructores.acceso.correo' => $c->email])
            ->post('/constructores/entrar/codigo', ['codigo' => '000000'])
            ->assertSessionHasErrors('codigo');

        $this->assertGuest('constructores');
    }

    public function test_sin_cuenta_no_se_manda_codigo_y_la_respuesta_es_la_misma(): void
    {
        $this->post('/constructores/entrar', ['correo' => 'nadie@correo.com'])->assertRedirect('/constructores/entrar/codigo');

        Mail::assertNothingSent();
    }

    public function test_solicitar_pide_sesion(): void
    {
        $this->get('/constructores/solicitar')->assertRedirect('/constructores/entrar');
    }

    public function test_un_constructor_no_entra_al_panel(): void
    {
        $this->actingAs(User::factory()->constructor()->create(), 'constructores');

        $this->get('/admin')->assertRedirect();
        $this->assertGuest('web');
    }

    public function test_pide_un_sabado_con_el_compromiso(): void
    {
        $c = User::factory()->constructor()->create();

        $this->actingAs($c, 'constructores')
            ->post('/constructores/solicitar', ['fecha' => '2027-01-09', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])
            ->assertRedirect('/constructores');

        $this->assertSame('2027-01-09', $c->autorizaciones()->firstOrFail()->fecha->toDateString());
        $this->assertSame('pendiente', $c->autorizaciones()->first()->estado->value);
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->hasTo('admon@vistaaltatx.com'));
    }

    public function test_rechaza_lo_que_no_es_un_sabado_valido(): void
    {
        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'constructores');

        // Entre semana, pasado, feriado obligatorio en sábado (1 de mayo y 25 de diciembre), y sin el compromiso.
        $this->post('/constructores/solicitar', ['fecha' => '2027-01-08', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasErrors('fecha');
        $this->post('/constructores/solicitar', ['fecha' => '2026-12-12', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasErrors('fecha');
        $this->post('/constructores/solicitar', ['fecha' => '2027-05-01', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasErrors('fecha');
        $this->post('/constructores/solicitar', ['fecha' => '2027-12-25', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasErrors('fecha');
        $this->post('/constructores/solicitar', ['fecha' => '2027-01-09'])->assertSessionHasErrors('acepto_condiciones');

        $this->assertSame(0, $c->autorizaciones()->count());
    }

    public function test_un_sabado_se_permite_y_no_se_repite(): void
    {
        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'constructores');

        $this->post('/constructores/solicitar', ['fecha' => '2027-03-20', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertRedirect('/constructores');
        $this->post('/constructores/solicitar', ['fecha' => '2027-03-20', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasErrors('fecha');
    }

    public function test_el_formulario_no_ofrece_feriados_obligatorios(): void
    {
        $this->actingAs(User::factory()->constructor()->create(), 'constructores')
            ->get('/constructores/solicitar')
            ->assertOk()
            ->assertViewHas('dias', fn (array $d): bool => isset($d['2027-01-09']) && ! isset($d['2027-05-01']))
            ->assertSee('data-calendario', false)
            ->assertSee('7:00 a 13:00');
    }

    public function test_con_sesion_se_ofrecen_los_permisos_y_para_trabajar_solo_sabados(): void
    {
        $this->get('/constructores')->assertDontSee('Cerrar sesión')->assertDontSee('Sin sesión iniciada')->assertDontSee('Sesión iniciada');

        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'constructores');

        $this->get('/constructores')
            ->assertSee('Solicitar acceso en sábado')
            ->assertSee('Solicitar acceso de maquinaria')
            ->assertSee('Sesión iniciada: '.$c->nombreCompleto())
            ->assertSee('Cerrar sesión');
        // El Jueves Santo es feriado opcional: ya no se ofrece ni se acepta.
        $this->get('/constructores/solicitar')
            ->assertViewHas('dias', fn (array $d): bool => isset($d['2027-03-20']) && ! isset($d['2027-03-25']) && ! isset($d['2027-03-27']));
        $this->post('/constructores/solicitar', ['fecha' => '2027-03-25', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])
            ->assertSessionHasErrors('fecha');
    }

    public function test_el_formulario_lista_al_final_los_dias_ya_solicitados(): void
    {
        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'constructores');

        $this->get('/constructores/solicitar')->assertDontSee('Días ya solicitados');

        $this->post('/constructores/solicitar', ['fecha' => '2027-01-09', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12']);

        $this->get('/constructores/solicitar')
            ->assertSeeInOrder(['Enviar solicitud', 'Días ya solicitados', 'Sábado 9 de enero de 2027', 'Malva 12', 'Pendiente']);
        // De la fecha más cercana a la más lejana, aunque se hayan pedido en otro orden.
        foreach (['2027-01-23', '2027-01-02'] as $otra) {
            $this->post('/constructores/solicitar', ['fecha' => $otra, 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12']);
        }
        foreach (['/constructores', '/constructores/solicitar'] as $pagina) {
            $html = $this->get($pagina)->getContent();
            $lista = substr($html, (int) strpos($html, 'Días ya solicitados'));
            $this->assertTrue(
                strpos($lista, '2 de enero de 2027') < strpos($lista, '9 de enero de 2027')
                && strpos($lista, '9 de enero de 2027') < strpos($lista, '23 de enero de 2027'),
                $pagina,
            );
        }

        // La portada los junta, con su tipo.
        $this->get('/constructores')->assertSeeInOrder(['Días ya solicitados', 'Sábado 9 de enero de 2027', 'Trabajo', 'Malva 12']);
        // Cada formulario lista lo suyo.
        $this->get('/constructores/maquinaria')->assertDontSee('Días ya solicitados');
    }

    public function test_la_administracion_pide_a_nombre_del_constructor(): void
    {
        $admin = User::factory()->create();
        $c = User::factory()->constructor()->create();
        $this->actingAs($admin);

        Livewire::test(ListAutorizacionesDeSabado::class)
            ->callAction('pedir', ['constructor_id' => $c->id, 'fecha' => '2027-01-09', 'acepto_condiciones' => true, 'calle' => 'Malva', 'numero' => '12'])
            ->assertHasNoActionErrors();

        $solicitud = $c->autorizaciones()->firstOrFail();
        $this->assertSame($admin->id, $solicitud->capturada_por);
        $this->assertSame('pendiente', $solicitud->estado->value);
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->hasTo($c->email));
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->hasTo('admon@vistaaltatx.com'));

        // Las mismas reglas que el formulario público: no se repite ni admite feriado obligatorio.
        foreach (['2027-01-09', '2027-05-01'] as $fecha) {
            Livewire::test(ListAutorizacionesDeSabado::class)
                ->callAction('pedir', ['constructor_id' => $c->id, 'fecha' => $fecha, 'acepto_condiciones' => true, 'calle' => 'Malva', 'numero' => '12'])
                ->assertHasActionErrors(['fecha']);
        }

        $this->assertSame(1, $c->autorizaciones()->count());
    }

    public function test_el_12_de_diciembre_es_obligatorio_y_un_opcional_en_domingo_no_cuenta(): void
    {
        // 12 de diciembre de 2027 es domingo: obligatorio, se lista.
        $this->get('/constructores')->assertSee('Virgen de Guadalupe');
        $this->assertTrue(CalendarioDeFeriados::de(2028)['2028-12-12'][1]);
        // 5 de mayo de 2024, opcional en domingo: no se genera.
        $this->assertArrayNotHasKey('2024-05-05', CalendarioDeFeriados::de(2024));
    }

    public function test_el_panel_lista_primero_la_fecha_mas_cercana(): void
    {
        $this->actingAs(User::factory()->create());
        $c = User::factory()->constructor()->create();
        $pedir = fn (string $fecha) => $c->autorizaciones()->create(['fecha' => $fecha, 'condiciones_aceptadas_en' => now()]);
        $hoy = now('America/Mexico_City')->toImmutable();

        $lejana = $pedir($hoy->addDays(30)->toDateString());
        $antigua = $pedir($hoy->subDays(30)->toDateString());
        $cercana = $pedir($hoy->addDays(2)->toDateString());
        $ayer = $pedir($hoy->subDay()->toDateString());

        Livewire::test(ListAutorizacionesDeSabado::class)
            ->assertCanSeeTableRecords([$cercana, $lejana, $ayer], inOrder: true)
            ->assertCanNotSeeTableRecords([$antigua]);
    }

    public function test_la_lista_de_solicitudes_es_publica_y_no_expone_contacto(): void
    {
        $admin = User::factory()->create();
        $uno = User::factory()->constructor()->create(['name' => 'Ana', 'apellido' => 'Ruiz', 'constructora' => 'Obras Norte']);
        $uno->autorizaciones()->create(['fecha' => '2027-01-09', 'condiciones_aceptadas_en' => now()])
            ->resolver(EstadoDeAutorizacion::Autorizada, $admin, 'Nota interna.');
        $otro = User::factory()->constructor()->create();
        $otro->autorizaciones()->create(['fecha' => '2027-01-23', 'condiciones_aceptadas_en' => now()]);

        $this->get('/constructores')->assertSee('/constructores/solicitudes', false);

        $this->get('/constructores/solicitudes')
            ->assertOk()
            ->assertSee('Ana Ruiz')
            ->assertSee('Obras Norte')
            ->assertSee('Autorizada')
            ->assertSee('Pendiente')
            ->assertSee('9 de enero de 2027')
            ->assertSee('23 de enero de 2027')
            ->assertDontSee($uno->email)
            ->assertDontSee($uno->telefono)
            ->assertDontSee('Nota interna.');
    }

    public function test_solo_la_administracion_autoriza_desde_la_lista(): void
    {
        $c = User::factory()->constructor()->create();
        $solicitud = $c->autorizaciones()->create(['fecha' => '2027-01-09', 'condiciones_aceptadas_en' => now()]);
        $ruta = '/constructores/solicitudes/'.$solicitud->id.'/autorizar';

        $this->get('/constructores/solicitudes')->assertDontSee($ruta, false);
        $this->post($ruta);
        $this->actingAs($c, 'constructores')->post($ruta);
        $this->assertSame('pendiente', $solicitud->fresh()->estado->value);
        Mail::assertNothingSent();

        $admin = User::factory()->create();
        $this->actingAs($admin, 'web')->get('/constructores/solicitudes')->assertSee($ruta, false);
        $this->actingAs($admin, 'web')->post($ruta)->assertRedirect('/constructores/solicitudes');

        $this->assertSame('autorizada', $solicitud->fresh()->estado->value);
        $this->assertSame($admin->id, $solicitud->fresh()->resuelta_por);
        Mail::assertSent(AvisoDeSabados::class, fn ($m) => $m->hasTo($c->email));
    }

    public function test_los_roles_se_acumulan_y_solo_admin_abre_el_panel(): void
    {
        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'web')->get('/admin')->assertForbidden();

        $c->assignRole('cobrador', 'vigilancia', 'comite');
        $this->actingAs($c->fresh(), 'web')->get('/admin')->assertForbidden();

        $this->artisan('usuario:rol', ['correo' => $c->email, 'roles' => ['admin']])->assertSuccessful();
        $this->assertCount(5, $c->fresh()->roles);
        $c->fresh()->assignRole('propietario');
        $this->assertCount(6, $c->fresh()->roles);
        $this->actingAs($c->fresh(), 'web')->get('/admin')->assertRedirect();
    }

    public function test_el_codigo_al_correo_no_abre_el_panel_aunque_sea_admin(): void
    {
        $c = User::factory()->constructor()->create();
        $c->assignRole('admin');
        $c->forceFill(['acceso_codigo_hash' => Hash::make('333333'), 'acceso_expira_en' => now()->addMinutes(5)])->save();

        $this->withSession(['constructores.acceso.correo' => $c->email])
            ->post('/constructores/entrar/codigo', ['codigo' => '333333'])
            ->assertRedirect('/constructores');

        $this->assertAuthenticated('constructores');
        $this->assertGuest('web');
    }

    public function test_sin_el_rol_constructor_no_se_pide_permiso(): void
    {
        $this->actingAs(User::factory()->create(), 'constructores')->get('/constructores/solicitar')->assertForbidden();
    }

    public function test_registrarse_con_el_correo_de_una_cuenta_no_la_reemplaza(): void
    {
        $admin = User::factory()->create(['email' => 'luis@correo.com']);

        $this->post('/constructores/registro', $this->envio())->assertSessionHasErrors('correo');

        $this->assertNotNull($admin->fresh());
        $this->assertSame(1, User::query()->count());
    }

    public function test_la_pantalla_de_usuarios_crea_cuentas_con_roles(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ListUsuarios::class)
            ->callAction('create', [
                'name' => 'Vigilante', 'email' => 'vigilante@correo.com', 'password' => 'una-contrasena-larga',
                'roles' => [(string) Role::findByName('vigilancia', 'web')->id],
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(['vigilancia'], User::query()->where('email', 'vigilante@correo.com')->firstOrFail()->getRoleNames()->all());
    }

    public function test_usuarios_indica_que_esta_verificado(): void
    {
        $admin = User::factory()->create();
        $verificado = User::factory()->constructor()->create();
        $this->actingAs($admin);

        Livewire::test(ListUsuarios::class)
            ->assertTableColumnExists('email', fn (TextColumn $c): bool => $c->getIcon($c->getState()) === Heroicon::OutlinedCheckCircle, $verificado)
            ->assertTableColumnExists('telefono', fn (TextColumn $c): bool => $c->getIcon($c->getState()) === Heroicon::OutlinedCheckCircle, $verificado)
            ->assertTableColumnExists('email', fn (TextColumn $c): bool => $c->getIcon($c->getState()) === Heroicon::OutlinedXCircle, $admin);
    }

    public function test_el_acceso_de_maquinaria_sigue_las_mismas_reglas_y_se_pide_aparte(): void
    {
        Mail::fake();
        $c = User::factory()->constructor()->create();
        $this->actingAs($c, 'constructores');
        // Trabajar, en sábado; la maquinaria, entre semana.
        $envio = ['fecha' => '2027-01-09', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'];
        // Maquinaria se envía sin casilla.
        $maquina = ['fecha' => '2027-01-06', 'maquinaria' => 'Retroexcavadora', 'calle' => 'Nube', 'numero' => 'Mz 3 lote 5'];

        $this->get('/constructores/maquinaria')->assertOk()->assertSee('Maquinaria que va a entrar')->assertDontSee('acepto_condiciones');
        $this->post('/constructores/maquinaria', $envio)->assertSessionHasErrors('maquinaria');
        // Sábado, domingo y obligatorios (en lunes y la Navidad de 2026) no.
        foreach (['2027-01-09', '2027-01-10', '2027-02-01', '2027-09-16', '2026-12-25'] as $no) {
            $this->post('/constructores/maquinaria', [...$maquina, 'fecha' => $no])->assertSessionHasErrors('fecha');
        }

        $this->post('/constructores/solicitar', $envio)->assertSessionHasNoErrors();
        $this->post('/constructores/maquinaria', $maquina)->assertSessionHasNoErrors();
        $this->post('/constructores/maquinaria', $maquina)->assertSessionHasErrors('fecha');
        // Un día hábil cualquiera.
        $this->post('/constructores/maquinaria', [...$maquina, 'fecha' => '2027-01-07'])->assertSessionHasNoErrors();

        $this->assertSame(['trabajo', 'maquinaria', 'maquinaria'], AutorizacionDeSabado::query()->orderBy('id')->get()->map(fn ($a) => $a->tipo->value)->all());
        Mail::assertSent(AvisoDeSabados::class, fn (AvisoDeSabados $m): bool => str_contains(implode(' ', $m->lineas), 'Retroexcavadora'));
        $this->get('/constructores/solicitudes')->assertSee('Maquinaria')->assertDontSee('Retroexcavadora');
    }

    public function test_un_admin_captura_maquinaria_desde_el_panel(): void
    {
        Mail::fake();
        $c = User::factory()->constructor()->create();
        $this->actingAs(User::factory()->create());

        Livewire::test(ListAutorizacionesDeSabado::class)
            ->callAction('pedir', ['constructor_id' => $c->id, 'tipo' => 'maquinaria', 'maquinaria' => 'Revolvedora', 'calle' => 'Clavel', 'numero' => '7', 'fecha' => '2027-01-08'])
            ->assertHasNoActionErrors();

        $this->assertSame('Revolvedora', AutorizacionDeSabado::query()->sole()->maquinaria);
    }

    public function test_el_permiso_pide_una_calle_del_fraccionamiento_y_un_numero(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->constructor()->create(), 'constructores');
        $envio = ['fecha' => '2027-01-09', 'acepto_condiciones' => '1'];

        $this->post('/constructores/solicitar', $envio)->assertSessionHasErrors(['calle', 'numero']);
        $this->post('/constructores/solicitar', [...$envio, 'calle' => 'Orquídea', 'numero' => '1'])->assertSessionHasErrors('calle');
        $this->post('/constructores/solicitar', [...$envio, 'calle' => 'Nube', 'numero' => 'Mz 3 lote 5'])->assertSessionHasNoErrors();

        $this->assertSame('Nube Mz 3 lote 5', AutorizacionDeSabado::query()->sole()->direccion());
        Mail::assertSent(AvisoDeSabados::class, fn (AvisoDeSabados $m): bool => str_contains(implode(' ', $m->lineas), 'Nube Mz 3 lote 5'));
        $this->get('/constructores/solicitudes')->assertDontSee('Mz 3 lote 5');
    }

    public function test_el_horario_del_sabado_se_toma_de_configuracion(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Configuracion::class)
            ->assertSet('data.sabado_desde', '07:00')
            ->set('data.sabado_desde', '08:00')->set('data.sabado_hasta', '07:00')->call('guardar')->assertHasErrors('data.sabado_hasta')
            ->set('data.sabado_hasta', '14:30')->call('guardar')->assertHasNoErrors();

        $this->actingAs(User::factory()->constructor()->create(), 'constructores');
        $this->get('/constructores/solicitar')->assertSee('de 8:00 a 14:30')->assertDontSee('7:00 a 13:00');
        // La maquinaria no cambia.
        $this->assertSame('de 7:00 a 13:00', Horario::de(TipoDeAutorizacion::Maquinaria));
    }

    public function test_la_configuracion_guarda_el_celular_del_admin(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Configuracion::class)
            ->set('data.celular_del_admin', '123')->call('guardar')->assertHasErrors('data.celular_del_admin')
            ->set('data.celular_del_admin', '+52 55 1234-5678')->call('guardar')->assertHasNoErrors();

        $this->assertSame('5512345678', Ajuste::valor(Ajuste::CELULAR_DEL_ADMIN));
    }

    public function test_la_solicitud_manda_un_sms_con_un_enlace_que_autoriza_durante_una_hora(): void
    {
        Mail::fake();
        ArrayOtpSender::$mensajes = [];
        Ajuste::guardar(Ajuste::CELULAR_DEL_ADMIN, '5500000000');
        $this->actingAs(User::factory()->constructor()->create(['constructora' => 'Edificaciones Peña']), 'constructores');
        $envio = ['acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'];

        $this->post('/constructores/solicitar', [...$envio, 'fecha' => '2027-01-09'])->assertSessionHasNoErrors();

        ['destinatario' => $para, 'texto' => $texto] = ArrayOtpSender::$mensajes[0];
        $this->assertSame('5500000000', $para);
        $this->assertStringStartsWith('Edificaciones Pena solicita trabajo el 09/01, para autorizar dar click aqui: ', $texto);
        $this->assertLessThanOrEqual(160, strlen($texto));
        $ruta = parse_url(Str::afterLast($texto, ' '), PHP_URL_PATH);

        // Abrirlo no autoriza por sí solo: lo hace el envío de la página.
        $this->get($ruta)->assertOk()->assertSee('id="autorizar"', false);
        $this->assertSame('pendiente', AutorizacionDeSabado::query()->sole()->estado->value);

        $this->post($ruta)->assertRedirect($ruta);
        $this->assertSame('autorizada', AutorizacionDeSabado::query()->sole()->estado->value);
        $this->get($ruta)->assertSee('Autorizada.');

        // Pasada la hora ya no sirve.
        $this->post('/constructores/solicitar', [...$envio, 'fecha' => '2027-01-16']);
        $ruta = parse_url(Str::afterLast(ArrayOtpSender::$mensajes[1]['texto'], ' '), PHP_URL_PATH);
        $this->travel(61)->minutes();
        $this->get($ruta)->assertSee('ya venció');
        $this->post($ruta);
        $this->assertSame('pendiente', AutorizacionDeSabado::query()->latest('id')->first()->estado->value);
    }

    public function test_sin_celular_configurado_no_se_manda_sms(): void
    {
        Mail::fake();
        ArrayOtpSender::$mensajes = [];
        $this->actingAs(User::factory()->constructor()->create(), 'constructores');

        $this->post('/constructores/solicitar', ['fecha' => '2027-01-09', 'acepto_condiciones' => '1', 'calle' => 'Malva', 'numero' => '12'])->assertSessionHasNoErrors();

        $this->assertSame([], ArrayOtpSender::$mensajes);
    }

    public function test_una_solicitud_se_deja_de_mostrar_dos_dias_despues_de_su_fecha(): void
    {
        $constructor = User::factory()->constructor()->create();
        $solicitud = $constructor->autorizaciones()->create(['fecha' => '2027-01-09', 'condiciones_aceptadas_en' => now()]);

        // Las 23:00 del día 10 en México, que en UTC ya es 11.
        $this->travelTo('2027-01-11 05:00:00');
        $this->assertSame(1, AutorizacionDeSabado::query()->vigentes()->count());

        $this->travelTo('2027-01-11 07:00:00');
        $this->assertSame(0, AutorizacionDeSabado::query()->vigentes()->count());
        $this->get('/constructores/solicitudes')->assertOk()->assertDontSee($constructor->nombreCompleto());
        $this->assertModelExists($solicitud);
    }

    public function test_el_calendario_de_maquinaria_no_ofrece_feriados_ni_dias_ya_pedidos(): void
    {
        $constructor = User::factory()->constructor()->create();
        $constructor->autorizaciones()->create(['fecha' => '2027-02-03', 'tipo' => 'maquinaria']);
        $this->actingAs($constructor, 'constructores');

        $vista = $this->get('/constructores/maquinaria')->assertOk()->assertSee('data-calendario', false);
        $dias = $vista->viewData('dias');

        $this->assertArrayHasKey('2027-02-02', $dias);
        $this->assertArrayNotHasKey('2027-02-01', $dias);
        $this->assertArrayNotHasKey('2027-02-03', $dias);
        $this->assertContains('2027-02-01', $vista->viewData('feriados'));
    }

    public function test_maquinaria_abre_con_el_dia_siguiente_elegido(): void
    {
        $this->actingAs(User::factory()->constructor()->create(), 'constructores');

        // Martes 12 a las 20:00 en México, que en UTC ya es miércoles.
        $this->travelTo('2027-01-13 02:00:00');
        $this->assertSame('2027-01-13', $this->get('/constructores/maquinaria')->viewData('elegida'));

        // Si mañana no se puede pedir, el siguiente que sí.
        $this->travelTo('2027-01-29 18:00:00');
        $this->assertSame('2027-02-02', $this->get('/constructores/maquinaria')->viewData('elegida'));
    }

    public function test_el_permiso_de_trabajo_abre_con_el_primer_dia_disponible(): void
    {
        $constructor = User::factory()->constructor()->create();
        $this->actingAs($constructor, 'constructores');
        $this->travelTo('2027-01-07 18:00:00');

        $this->assertSame('2027-01-09', $this->get('/constructores/solicitar')->viewData('elegida'));

        // Uno ya pedido no se vuelve a ofrecer.
        $constructor->autorizaciones()->create(['fecha' => '2027-01-09', 'condiciones_aceptadas_en' => now()]);
        $this->assertSame('2027-01-16', $this->get('/constructores/solicitar')->viewData('elegida'));
    }

    public function test_las_reglas_marcan_los_obligatorios_de_cualquier_ano(): void
    {
        $de2028 = CalendarioDeFeriados::de(2028);

        foreach (['2028-04-14', '2028-04-15', '2028-05-10', '2028-11-02', '2028-12-24', '2028-12-31', '2028-02-07'] as $fecha) {
            $this->assertTrue($de2028[$fecha][1] ?? false, $fecha);
        }

        $this->assertFalse($de2028['2028-04-13'][1]);
        $this->assertArrayHasKey('2030-10-01', CalendarioDeFeriados::de(2030));
    }

    public function test_configuracion_genera_dias_y_respeta_los_movidos_a_obligatorios(): void
    {
        $this->actingAs(User::factory()->create());
        $reyes = Feriado::query()->whereDate('fecha', '2027-01-06')->sole();

        $pantalla = Livewire::test(Configuracion::class)
            ->call('moverFeriado', $reyes->id, true)
            ->set('anio', 2027)->call('generarFeriados')
            ->set('anio', 2028)->call('generarFeriados');

        $this->assertTrue($reyes->fresh()->obligatorio);
        // Actualizar un año no borra ni duplica sus días.
        $this->assertSame(count(CalendarioDeFeriados::de(2027)), Feriado::query()->whereYear('fecha', 2027)->count());
        $this->assertTrue(Feriados::esObligatorio($reyes->fecha));
        $this->assertSame(2028, Feriados::ultimoAnio());

        $pantalla->call('moverFeriado', $reyes->id, false);
        $this->assertFalse($reyes->fresh()->obligatorio);

        // Uno obligatorio por regla no se puede hacer opcional.
        $navidad = Feriado::query()->whereDate('fecha', '2027-12-25')->sole();
        $pantalla->call('moverFeriado', $navidad->id, false);
        $this->assertTrue($navidad->fresh()->obligatorio);
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(User::factory()->constructor()->create(), 'constructores')
            ->post('/constructores/salir')->assertRedirect('/constructores');

        $this->assertGuest('constructores');
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\Cartas;

use App\Filament\Pages\Configuracion;
use App\Filament\Resources\CartasDeNoAdeudo\Pages\ListCartasDeNoAdeudo;
use App\Models\Ajuste;
use App\Models\CartaDeNoAdeudo;
use App\Models\User;
use App\Support\Cartas\DatosDeLaCarta;
use App\Support\Cartas\PdfDeCarta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CartasDeNoAdeudoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cartas.llave' => base64_encode(str_repeat('a', 32))]);
        $this->travelTo('2026-12-22 18:00:00');
    }

    private function configurar(): void
    {
        Ajuste::guardar(DatosDeLaCarta::TELEFONO, '+52 414 000 0000');
        Ajuste::guardar(DatosDeLaCarta::CORREO, 'admon@ejemplo.test');
        Ajuste::guardar(DatosDeLaCarta::DOMICILIO, 'Av. Girasoles # 81');
        Ajuste::guardar(DatosDeLaCarta::ADMINISTRACION, json_encode([['nombre' => 'Ana Ejemplo', 'cargo' => 'Administradora']]));
        Ajuste::guardar(DatosDeLaCarta::SIGUIENTE_FOLIO, '12');
    }

    private function emitir(): CartaDeNoAdeudo
    {
        return CartaDeNoAdeudo::emitir(
            ['tratamiento' => 'Sra.', 'propietario' => 'Marta Ejemplo', 'direccion' => 'Margarita #8'],
            User::factory()->create(['name' => 'Admin', 'apellido' => 'Emisor']),
        );
    }

    public function test_la_configuracion_guarda_los_datos_de_la_carta(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(Configuracion::class)
            ->set('data.'.DatosDeLaCarta::TELEFONO, '414 000 0000')
            ->set('data.'.DatosDeLaCarta::CORREO, 'admon@ejemplo.test')
            ->set('data.'.DatosDeLaCarta::DOMICILIO, 'Av. Girasoles # 81')
            ->set('data.'.DatosDeLaCarta::ADMINISTRACION, [['nombre' => 'Ana Ejemplo', 'cargo' => 'Administradora']])
            ->set('data.'.DatosDeLaCarta::SIGUIENTE_FOLIO, 12)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame([], DatosDeLaCarta::faltantes());
        $this->assertSame('Ana Ejemplo', DatosDeLaCarta::actuales()['administracion'][0]['nombre']);
    }

    public function test_sin_datos_no_se_emite(): void
    {
        $this->expectExceptionMessage('teléfono de administración');

        $this->emitir();
    }

    public function test_emite_con_folio_secuencial_fechas_y_sello(): void
    {
        $this->configurar();

        $carta = $this->emitir();

        $this->assertSame('CNA012', $carta->clave());
        $this->assertSame('CNA013', $this->emitir()->clave());
        $this->assertSame('2026-12-31', $carta->sin_adeudos_hasta->toDateString());
        $this->assertSame('2027-01-21', $carta->vigente_hasta->toDateString());
        $this->assertStringContainsString('|CNA012|2026-12-22|Sra.|Marta Ejemplo|Margarita #8|2026-12-31|2027-01-21|Admin Emisor||', $carta->fresh()->cadenaOriginal());
        $this->assertTrue($carta->fresh()->selloValido());

        // Cambiar un dato guardado rompe el sello.
        $carta->forceFill(['propietario' => 'Otra Persona'])->save();
        $this->assertFalse($carta->fresh()->selloValido());
    }

    public function test_el_pdf_es_de_una_hoja_y_lleva_quien_emite_sin_lineas_de_firma(): void
    {
        $this->configurar();
        $carta = $this->emitir();

        $html = PdfDeCarta::html($carta);
        foreach (['CNA012', 'Marta Ejemplo', 'Margarita #8', '31 de diciembre de 2026', 'Ana Ejemplo - Administradora', 'Emitida por Admin Emisor', 'No requiere firma autógrafa'] as $texto) {
            $this->assertStringContainsString($texto, $html);
        }
        $this->assertStringNotContainsString('______', $html);

        $pdf = PdfDeCarta::generar($carta);
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
    }

    public function test_el_qr_lleva_a_la_validacion_y_dice_el_estado(): void
    {
        $this->configurar();
        $carta = $this->emitir();
        $ruta = parse_url($carta->enlaceDeValidacion(), PHP_URL_PATH);

        $this->get($ruta)->assertOk()->assertSee('auténtica y vigente')->assertSee('Marta Ejemplo')->assertSee('Admin Emisor');

        $this->travelTo('2027-02-01');
        $this->get($ruta)->assertSee('vencida');

        $carta->forceFill(['cancelada_en' => now()])->save();
        $this->get($ruta)->assertSee('cancelada');
    }

    public function test_la_validacion_descarga_el_pdf_solo_si_la_carta_vale(): void
    {
        $this->configurar();
        $carta = $this->emitir();
        $pdf = '/validar/'.$carta->codigo.'/pdf';

        $this->get('/validar/'.$carta->codigo)->assertSee('Descargar PDF')->assertSee($pdf, false);
        $this->get($pdf)->assertOk()->assertDownload($carta->clave().'.pdf');

        $carta->forceFill(['cancelada_en' => now()])->save();

        $this->get('/validar/'.$carta->codigo)->assertDontSee('Descargar PDF');
        $this->get($pdf)->assertNotFound();
    }

    public function test_a_mano_pide_folio_y_final_del_sello(): void
    {
        $this->configurar();
        $carta = $this->emitir();

        $this->get('/validar')->assertOk()->assertDontSee('Marta Ejemplo');
        $this->post('/validar', ['folio' => 'CNA012', 'sello' => 'xxxxxxxx'])->assertSessionHasErrors('folio');
        $this->post('/validar', ['folio' => 'CNA012', 'sello' => substr($carta->sello, -8)])->assertRedirect('/validar/'.$carta->codigo);
    }

    public function test_el_panel_emite_descarga_y_cancela(): void
    {
        $this->configurar();
        $this->actingAs(User::factory()->create());

        Livewire::test(ListCartasDeNoAdeudo::class)
            ->callAction('emitir', ['tratamiento' => 'Sr.', 'propietario' => 'Luis Ejemplo', 'direccion' => 'Clavel #3'])
            ->assertHasNoActionErrors()
            ->assertFileDownloaded('CNA012.pdf');

        $carta = CartaDeNoAdeudo::query()->sole();

        Livewire::test(ListCartasDeNoAdeudo::class)->callTableAction('cancelar', $carta);

        $this->assertSame('cancelada', $carta->fresh()->estado());
    }
}

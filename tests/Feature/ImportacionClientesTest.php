<?php

namespace Tests\Feature;

use App\Models\ClienteImportacion;
use App\Models\Customer;
use App\Models\EquipmentType;
use App\Models\User;
use App\Services\Clientes\ImportacionClientes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

class ImportacionClientesTest extends TestCase
{
    use DatabaseTransactions, UsaApi;

    /**
     * Las 10 filas del Excel de ejemplo: 8 se crean, 1 duplicada (teléfono
     * repetido en el archivo) y 1 con error (teléfono de 9 dígitos). Una de
     * las que se crean va sin estado (datos incompletos).
     *
     * @param  string  $p  prefijo de 6 dígitos para que los teléfonos no choquen con datos reales
     */
    public static function filasDeEjemplo(string $asesor, string $tipoEquipo, string $p = '722123'): array
    {
        return [
            // ID, Tipo, Nombre, Apellido, Teléfono, RFC, Correo, Asesor, Tipo de equipo, Congreso, Promo, Estado, Municipio, Colonia, CP, Calle, Comentarios, Nombre original
            ['A-001', 'Cliente', 'Juan', 'Pérez López', $p.'4501', 'PELJ800101AB1', 'juan.perez@ejemplo.com', $asesor, mb_strtolower($tipoEquipo), '', 'Sí', 'Estado de México', 'toluca', 'Centro', '50000', 'Av. Juárez 12', 'Cliente de toda la vida', 'Dr. Juan Pérez López'],
            ['A-002', 'Prospecto', 'Clínica San Rafael', '-', $p.'4502', '', '', $asesor, '', '', 'No', 'Ciudad de México', 'Benito Juárez', 'Del Valle', '03100', 'Insurgentes Sur 800', '', ''],
            ['A-003', 'Cliente', 'María', 'Gómez', $p.'4503', '', 'maria@ejemplo.com', $asesor, $tipoEquipo, '', 'Sí', '', '', '', '', '', 'Sin estado: debe quedar con datos incompletos', ''],
            ['A-004', 'Cliente', 'Pedro', 'Ramírez', $p.'4504', '', '', $asesor, 'RAYOS X PORTÁTIL', '', 'No', 'Jalisco', 'Zapopan', '', '45000', '', 'Tipo de equipo que no existe', ''],
            ['A-005', 'Prospecto', 'Laura', 'Sánchez', $p.'4505', '', '', 'Fulano Que No Existe', '', '', 'Sí', 'Puebla', 'Puebla', '', '', '', 'Asesor que no existe', ''],
            ['A-006', 'Cliente', 'Juan', 'Pérez (repetido)', $p.'4501', '', '', $asesor, '', '', 'No', 'México', 'Toluca', '', '', '', 'Teléfono repetido: se omite', ''],
            ['A-007', 'Cliente', 'Teléfono', 'Corto', '72212345', '', '', $asesor, '', '', 'No', 'México', 'Metepec', '', '', '', 'Teléfono de 8 dígitos: error', ''],
            ['A-008', 'Cliente', 'Hospital Ángeles', '-', '+52 '.$p.'4508', '', 'contacto@angeles.ejemplo', '', 'Sin tipo de equipo', '', 'No', 'Puebla', 'Puebla', 'La Paz', '72160', 'Kepler 2143', 'Teléfono con lada 52', ''],
            ['A-009', 'Cliente', 'Roberto', 'Díaz', $p.'4509', '', '', $asesor, $tipoEquipo, '', 'Si', 'CDMX', 'Coyoacán', 'Centro', '4000', 'Hidalgo 5', 'CP de 4 dígitos (Excel quitó el cero)', ''],
            ['A-010', 'Prospecto', 'Ana', 'Torres', $p.'4510', '', 'ana@ejemplo.com', $asesor, '', '', 'No', 'Michoacán', 'Morelia', '', '58000', '', 'Estado escrito corto', ''],
        ];
    }

    private string $prefijo;
    private User $admin;
    private EquipmentType $tipo;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        // Municipios de INEGI sin salir a internet.
        Http::fake(['gaia.inegi.org.mx/*' => Http::response(['datos' => array_map(fn ($m) => ['nomgeo' => $m],
            ['Toluca', 'Metepec', 'Benito Juárez', 'Coyoacán', 'Zapopan', 'Puebla', 'Morelia'])])]);

        $this->prefijo = (string) random_int(310000, 399999);
        $this->admin = $this->usuarioApi(admin: true, atributos: ['name' => 'ASESOR PRUEBA '.Str::random(6)]);
        $this->admin->setAttribute('ficha_completada', true);
        $this->tipo = EquipmentType::create(['name' => 'TIPO PRUEBA '.Str::random(6)]);
    }

    private function archivo(?array $filas = null, string $hoja = ImportacionClientes::HOJA): UploadedFile
    {
        $filas ??= self::filasDeEjemplo($this->admin->name, $this->tipo->name, $this->prefijo);
        $libro = app(ImportacionClientes::class)->plantilla($filas);
        $libro->getActiveSheet()->setTitle($hoja);
        // Una hoja de más que se debe ignorar.
        $libro->createSheet()->setTitle('Notas')->setCellValue('A1', 'Esta hoja no se importa');

        $ruta = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        IOFactory::createWriter($libro, 'Xlsx')->save($ruta);

        return new UploadedFile($ruta, 'clientes-ejemplo.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function subir(?UploadedFile $archivo = null): ClienteImportacion
    {
        $this->actingAs($this->admin)
            ->post(route('commercial.clientes.importar.store'), ['archivo' => $archivo ?? $this->archivo()])
            ->assertRedirect();

        return ClienteImportacion::query()->latest('id')->firstOrFail();
    }

    private function tel(string $fin): string
    {
        return $this->prefijo.$fin;
    }

    public function test_la_vista_previa_clasifica_las_filas_sin_guardar_clientes(): void
    {
        $antes = Customer::count();
        $imp = $this->subir();

        $this->assertSame(ClienteImportacion::REVISADA, $imp->estado);
        $this->assertSame(10, $imp->total_filas);
        $this->assertSame(8, $imp->porCrear());
        $this->assertSame(1, $imp->duplicados);
        $this->assertSame(1, $imp->errores);
        $this->assertSame(1, $imp->incompletos);
        $this->assertSame($antes, Customer::count(), 'La vista previa no debe guardar clientes');

        $motivos = collect($imp->problemas())->keyBy('id_origen');
        $this->assertSame('duplicado', $motivos['A-006']['resultado']);
        $this->assertStringContainsString('fila 2', $motivos['A-006']['motivo']);
        $this->assertSame('error', $motivos['A-007']['resultado']);
        $this->assertStringContainsString('10 dígitos', $motivos['A-007']['motivo']);

        $this->get(route('commercial.clientes.importar.show', $imp))->assertOk()
            ->assertSee('Vista previa de la importación')->assertSee('Confirmar importación')->assertSee('Datos incompletos');
    }

    public function test_confirmar_crea_los_clientes_con_las_reglas_del_formulario(): void
    {
        $imp = $this->subir();
        $this->post(route('commercial.clientes.importar.confirmar', $imp))->assertRedirect(route('commercial.clientes.importar.show', $imp));

        $imp->refresh();
        $this->assertSame(ClienteImportacion::IMPORTADA, $imp->estado);
        $this->assertSame(8, $imp->creados);
        $this->assertNotNull($imp->importada_en);
        $this->assertSame(8, Customer::where('importacion_id', $imp->id)->count());

        $juan = Customer::where('legacy_id', 'A-001')->firstOrFail();
        $this->assertSame($this->tel('4501'), $juan->telefono);
        $this->assertSame('México', $juan->estado);
        $this->assertSame('Toluca', $juan->municipio, 'El municipio se corrige al nombre oficial');
        $this->assertSame($this->admin->id, $juan->asesor_id);
        $this->assertSame($this->tipo->id, $juan->categoria_id, 'Tipo de equipo sin importar mayúsculas');
        $this->assertTrue((bool) $juan->recibe_promocion);
        $this->assertSame('cliente', $juan->etapa);
        $this->assertSame('PELJ800101AB1', $juan->rfc);
        $this->assertStringContainsString('Av. Juárez 12, Col. Centro, C.P. 50000, Toluca, México', $juan->direccion);
        $this->assertStringContainsString('Nombre original: Dr. Juan Pérez López', $juan->comentarios);
        $this->assertFalse($juan->datosIncompletos());

        $clinica = Customer::where('legacy_id', 'A-002')->firstOrFail();
        $this->assertNull($clinica->apellido, 'El apellido «-» se guarda vacío');
        $this->assertSame('prospecto', $clinica->etapa);

        $this->assertTrue(Customer::where('legacy_id', 'A-003')->firstOrFail()->datosIncompletos());
        $this->assertNull(Customer::where('legacy_id', 'A-004')->value('categoria_id'), 'Tipo de equipo inexistente: sin tipo');
        $this->assertNull(Customer::where('legacy_id', 'A-005')->value('asesor_id'), 'Asesor inexistente: sin asesor (no quien importa)');
        $this->assertSame($this->tel('4508'), Customer::where('legacy_id', 'A-008')->value('telefono'), 'Se quita la lada 52');
        $this->assertSame('04000', Customer::where('legacy_id', 'A-009')->value('codigo_postal'));
        $this->assertSame('Ciudad de México', Customer::where('legacy_id', 'A-009')->value('estado'));
        $this->assertSame('Michoacán de Ocampo', Customer::where('legacy_id', 'A-010')->value('estado'));

        $this->assertDatabaseMissing('clientes', ['legacy_id' => 'A-006']);
        $this->assertDatabaseMissing('clientes', ['legacy_id' => 'A-007']);
        // Sin seguimientos ni avisos de agenda.
        $this->assertSame(0, Customer::where('importacion_id', $imp->id)->has('seguimientos')->count());

        // Confirmar otra vez no duplica nada.
        $this->post(route('commercial.clientes.importar.confirmar', $imp))->assertSessionHasErrors('importacion');
        $this->assertSame(8, Customer::where('importacion_id', $imp->id)->count());
    }

    public function test_el_mismo_archivo_no_se_importa_dos_veces_y_detecta_telefonos_de_la_base(): void
    {
        Customer::create(['nombre' => 'YA EXISTE', 'telefono' => $this->tel('4510'), 'activo' => true, 'etapa' => 'cliente']);

        $primera = $this->subir();
        $this->assertSame(7, $primera->porCrear());
        $this->assertStringContainsString('YA EXISTE', collect($primera->problemas())->firstWhere('id_origen', 'A-010')['motivo']);
        $this->post(route('commercial.clientes.importar.confirmar', $primera));

        $segunda = $this->subir();
        $this->assertSame(0, $segunda->porCrear());
        $this->assertSame(9, $segunda->duplicados);
        $this->get(route('commercial.clientes.importar.show', $segunda))->assertSee('No hay ningún cliente nuevo que importar');
    }

    public function test_si_alguien_registra_al_cliente_antes_de_confirmar_se_omite(): void
    {
        $imp = $this->subir();
        Customer::create(['nombre' => 'REGISTRADO A MANO', 'telefono' => $this->tel('4502'), 'activo' => true, 'etapa' => 'cliente']);

        $this->post(route('commercial.clientes.importar.confirmar', $imp))->assertRedirect();

        $this->assertSame(7, $imp->fresh()->creados);
        $this->assertDatabaseMissing('clientes', ['legacy_id' => 'A-002']);
    }

    public function test_los_importados_no_cuentan_como_nuevos_este_mes_y_se_filtran(): void
    {
        $imp = $this->subir();
        $this->post(route('commercial.clientes.importar.confirmar', $imp));

        $this->get(route('commercial.clientes.index'))->assertOk()
            ->assertSee('Importado')->assertSee('Datos incompletos')->assertSee('data-importado="1"', false)
            ->assertSee('data-incompleto="1"', false)->assertSee('Importar desde Excel');
    }

    public function test_descarga_el_excel_de_errores_y_omitidos(): void
    {
        $imp = $this->subir();
        $respuesta = $this->get(route('commercial.clientes.importar.problemas', $imp));
        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respuesta->headers->get('Content-Type'));

        $ruta = tempnam(sys_get_temp_dir(), 'rev').'.xlsx';
        file_put_contents($ruta, $respuesta->streamedContent());
        $libro = IOFactory::load($ruta);
        $this->assertSame(['Omitidos y errores', 'Importados con aviso'], $libro->getSheetNames());
        $this->assertSame('A-006', $libro->getSheet(0)->getCell('B2')->getValue());
        $this->assertSame('A-007', $libro->getSheet(0)->getCell('B3')->getValue());
    }

    public function test_rechaza_archivo_sin_la_hoja_para_importar(): void
    {
        $this->actingAs($this->admin)
            ->post(route('commercial.clientes.importar.store'), ['archivo' => $this->archivo(hoja: 'Hoja1')])
            ->assertSessionHasErrors(['archivo' => 'El archivo no tiene la hoja «Para importar». Hojas que trae: Hoja1, Notas.']);
        $this->assertSame(0, ClienteImportacion::where('user_id', $this->admin->id)->count());
    }

    public function test_rechaza_mas_de_cinco_mil_filas(): void
    {
        $filas = [];
        for ($i = 0; $i < ImportacionClientes::MAX_FILAS + 1; $i++) {
            $filas[] = ['X-'.$i, 'Cliente', 'Cliente '.$i, '-', (string) (5500000000 + $i)];
        }
        $this->actingAs($this->admin)
            ->post(route('commercial.clientes.importar.store'), ['archivo' => $this->archivo($filas)])
            ->assertSessionHasErrors('archivo');
    }

    public function test_solo_quien_tiene_permiso_de_importar_entra(): void
    {
        $vendedor = $this->usuarioApi(['clientes.ver', 'clientes.crear']);
        $vendedor->setAttribute('ficha_completada', true);

        $this->actingAs($vendedor)->get(route('commercial.clientes.importar'))->assertForbidden();
        $this->actingAs($vendedor)->post(route('commercial.clientes.importar.store'), ['archivo' => $this->archivo()])->assertForbidden();
        $this->actingAs($vendedor)->get(route('commercial.clientes.index'))->assertDontSee('Importar desde Excel');

        $this->actingAs($this->admin)->get(route('commercial.clientes.importar'))->assertOk()->assertSee('Para importar');
    }

    public function test_descartar_una_vista_previa_no_deja_rastro(): void
    {
        $imp = $this->subir();
        Storage::disk('local')->assertExists($imp->archivo_path);

        $this->post(route('commercial.clientes.importar.descartar', $imp))->assertRedirect(route('commercial.clientes.importar'));

        $this->assertModelMissing($imp);
        Storage::disk('local')->assertMissing($imp->archivo_path);
    }
}

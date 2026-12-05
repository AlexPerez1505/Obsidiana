<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\EquipmentModel;
use App\Models\EquipmentType;
use App\Models\OrdenServicio;
use App\Models\Subtype;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\Concerns\UsaApi;
use Tests\TestCase;

/**
 * Recibir equipo: marca y modelo salen del catálogo según el tipo (con
 * "Otra" para lo que no manejamos) y los accesorios van con el equipo.
 */
class ServicioTecnicoRecepcionCatalogoTest extends TestCase
{
    use DatabaseTransactions, UsaApi;

    public function test_la_recepcion_trae_marcas_y_modelos_del_tipo_y_accesorios_por_clase(): void
    {
        $tipo = EquipmentType::create(['name' => 'ENDOSCOPIA '.Str::random(4)]);
        $sub = Subtype::create(['equipment_type_id' => $tipo->id, 'name' => 'VIDEOGASTROSCOPIO']);
        $marca = Brand::create(['name' => 'OLYMPUS-'.Str::random(4)]);
        $sub->brands()->attach($marca->id);
        EquipmentModel::create(['brand_id' => $marca->id, 'subtype_id' => $sub->id, 'name' => 'GIF-Q140']);

        $u = $this->usuarioApi(['st.ver', 'st.recibir']);
        $u->setAttribute('ficha_completada', true);

        $html = $this->actingAs($u)->get(route('st.create'))->assertOk()
            ->assertSee('Contacto para avisos (opcional)')
            ->assertSee('Tapón de biopsia')
            ->assertSee('data-acc-clase="endoscopio"', false)
            ->getContent();

        preg_match('/var CATALOGO = (\{.*?\});/s', $html, $m);
        $catalogo = json_decode($m[1] ?? '{}', true);
        $this->assertSame($marca->name, $catalogo[$tipo->id][0]['marca']);
        $this->assertSame(['n' => 'GIF-Q140', 's' => 'VIDEOGASTROSCOPIO'], $catalogo[$tipo->id][0]['modelos'][0]);

        // Las casillas nuevas de endoscopio se guardan y se leen con su nombre.
        $this->assertSame('Válvula de succión', OrdenServicio::ACCESORIOS['valvula_succion']);
        foreach (OrdenServicio::ACCESORIOS_POR_CLASE as $claves) {
            foreach ($claves as $c) {
                $this->assertArrayHasKey($c, OrdenServicio::ACCESORIOS);
            }
        }
    }
}

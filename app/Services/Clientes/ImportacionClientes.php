<?php

namespace App\Services\Clientes;

use App\Models\ClienteImportacion;
use App\Models\Congress;
use App\Models\Customer;
use App\Models\EquipmentType;
use App\Models\User;
use App\Support\Mexico;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;

/**
 * Importación de clientes desde la hoja «Para importar» de un Excel.
 *
 * Funciona en dos pasos: analizar() revisa cada fila sin guardar nada (eso es
 * la vista previa) e importar() vuelve a revisar el mismo archivo y guarda
 * todo en una sola transacción, de modo que si algo falla no queda nada a
 * medias. Se vuelve a revisar porque entre la vista previa y la confirmación
 * alguien pudo registrar a uno de esos clientes a mano.
 *
 * Las reglas son las del formulario de registro (teléfono a 10 dígitos, RFC
 * en mayúsculas, estado del catálogo, dirección armada con sus partes), con
 * dos diferencias a propósito: el estado y el municipio pueden faltar (el
 * cliente queda con "Datos incompletos") y no se crean seguimientos ni avisos.
 */
class ImportacionClientes
{
    public const HOJA = 'Para importar';

    public const MAX_FILAS = 5000;

    /** Clientes que se insertan por bloque dentro de la transacción. */
    private const BLOQUE = 500;

    /** Filas que se enseñan en la vista previa. */
    private const MUESTRA = 50;

    /** Encabezado (sin acentos, minúsculas y sin lo que va entre paréntesis) → campo. */
    private const COLUMNAS = [
        'id origen' => 'legacy_id',
        'tipo' => 'tipo',
        'nombre' => 'nombre',
        'apellido' => 'apellido',
        'telefono' => 'telefono',
        'rfc' => 'rfc',
        'correo' => 'correo',
        'asesor de ventas' => 'asesor',
        'tipo de equipo' => 'tipo_equipo',
        'congreso' => 'congreso',
        'recibe promocion' => 'promocion',
        'estado' => 'estado',
        'municipio' => 'municipio',
        'colonia' => 'colonia',
        'codigo postal' => 'codigo_postal',
        'calle y numero' => 'calle',
        'comentarios' => 'comentarios',
        'nombre original' => 'nombre_original',
    ];

    private const OBLIGATORIAS = ['nombre' => 'Nombre', 'telefono' => 'Teléfono'];

    /** Catálogos del análisis en curso (se cargan una vez por archivo). */
    private array $tipos = [];
    private array $congresos = [];
    private array $asesores = [];
    private array $estados = [];
    private array $municipios = [];

    public function __construct(private readonly RegistroClientes $registro)
    {
    }

    /**
     * Lee el archivo y clasifica cada fila: se crea, se omite por duplicado o
     * tiene un error. No guarda nada.
     *
     * @return array{filas: array<int, array>, total: int, por_crear: int, duplicados: int, errores: int, incompletos: int, ignoradas: array<int, string>}
     */
    public function analizar(string $ruta): array
    {
        [$filas, $ignoradas] = $this->leer($ruta);

        $this->cargarCatalogos();

        // Lo que ya está en la base, para marcar duplicados sin una consulta por fila.
        $telefonos = [];
        Customer::query()->whereNotNull('telefono')->where('telefono', '!=', '')
            ->selectRaw("RIGHT(REGEXP_REPLACE(telefono, '[^0-9]', ''), 10) AS t, nombre, apellido")
            ->each(function ($c) use (&$telefonos) {
                $telefonos[$c->t] ??= trim($c->nombre.' '.$c->apellido);
            }, 2000);
        $legados = Customer::query()->whereNotNull('legacy_id')->pluck('legacy_id')
            ->mapWithKeys(fn ($id) => [mb_strtolower(trim($id)) => true])->all();
        $rfcs = Customer::query()->whereNotNull('rfc')->pluck('rfc')
            ->mapWithKeys(fn ($r) => [mb_strtoupper(trim($r)) => true])->all();

        // Lo que ya apareció más arriba en el mismo archivo: número de fila.
        $vistosTel = [];
        $vistosId = [];
        $vistosRfc = [];

        $resultado = [];
        foreach ($filas as $numero => $celdas) {
            $r = $this->revisarFila($numero, $celdas);

            if ($r['resultado'] === 'crear') {
                $tel = $r['datos']['telefono'];
                $id = $r['datos']['legacy_id'] !== null ? mb_strtolower($r['datos']['legacy_id']) : null;
                $rfc = $r['datos']['rfc'];

                $motivo = match (true) {
                    $id !== null && isset($legados[$id]) => "Ya se importó antes (ID origen {$r['id_origen']}).",
                    isset($telefonos[$tel]) => 'Ya hay un cliente con ese teléfono: '.($telefonos[$tel] ?: 'sin nombre').'.',
                    $rfc !== null && isset($rfcs[$rfc]) => 'Ya hay un cliente con ese RFC.',
                    $id !== null && isset($vistosId[$id]) => "El ID origen se repite en el archivo (fila {$vistosId[$id]}).",
                    isset($vistosTel[$tel]) => "El teléfono se repite en el archivo (fila {$vistosTel[$tel]}).",
                    $rfc !== null && isset($vistosRfc[$rfc]) => "El RFC se repite en el archivo (fila {$vistosRfc[$rfc]}).",
                    default => null,
                };

                if ($motivo) {
                    $r['resultado'] = 'duplicado';
                    $r['motivo'] = $motivo;
                } else {
                    $vistosTel[$tel] = $numero;
                    if ($id !== null) {
                        $vistosId[$id] = $numero;
                    }
                    if ($rfc !== null) {
                        $vistosRfc[$rfc] = $numero;
                    }
                }
            }

            $resultado[] = $r;
        }

        $cuenta = fn (string $tipo) => count(array_filter($resultado, fn ($r) => $r['resultado'] === $tipo));

        return [
            'filas' => $resultado,
            'total' => count($resultado),
            'por_crear' => $cuenta('crear'),
            'duplicados' => $cuenta('duplicado'),
            'errores' => $cuenta('error'),
            'incompletos' => count(array_filter($resultado, fn ($r) => $r['resultado'] === 'crear' && $r['incompleto'])),
            'ignoradas' => $ignoradas,
        ];
    }

    /** Analiza el archivo subido y deja la vista previa guardada. */
    public function prevista(string $ruta, string $rutaGuardada, string $nombreOriginal, User $quien): ClienteImportacion
    {
        $analisis = $this->analizar($ruta);

        return ClienteImportacion::create([
            'user_id' => $quien->id,
            'archivo_nombre' => mb_substr($nombreOriginal, 0, 255),
            'archivo_path' => $rutaGuardada,
            'estado' => ClienteImportacion::REVISADA,
        ] + $this->resumen($analisis));
    }

    /**
     * Guarda los clientes de una vista previa. Todo o nada: si una sola
     * inserción falla, la transacción se deshace y no queda ningún cliente.
     */
    public function importar(ClienteImportacion $importacion, string $ruta): ClienteImportacion
    {
        if (! $importacion->revisada()) {
            throw new ImportacionInvalida('Esta importación ya se confirmó.');
        }

        $analisis = $this->analizar($ruta);
        $crear = array_values(array_filter($analisis['filas'], fn ($r) => $r['resultado'] === 'crear'));

        try {
            DB::transaction(function () use ($importacion, $analisis, $crear) {
                // Candado: si le dan dos veces a "Confirmar", la segunda espera y ve que ya se hizo.
                $fresca = ClienteImportacion::query()->lockForUpdate()->findOrFail($importacion->id);
                if (! $fresca->revisada()) {
                    throw new ImportacionInvalida('Esta importación ya se confirmó.');
                }

                $ahora = now();
                foreach (array_chunk($crear, self::BLOQUE) as $bloque) {
                    Customer::query()->insert(array_map(fn ($r) => $r['datos'] + [
                        'importacion_id' => $importacion->id,
                        'activo' => true,
                        'created_at' => $ahora,
                        'updated_at' => $ahora,
                    ], $bloque));
                }

                $fresca->update([
                    'estado' => ClienteImportacion::IMPORTADA,
                    'importada_en' => $ahora,
                    'error' => null,
                    'creados' => count($crear),
                ] + $this->resumen($analisis));
            });
        } catch (ImportacionInvalida $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $importacion->update(['error' => mb_substr($e->getMessage(), 0, 2000)]);

            throw new ImportacionInvalida('No se guardó ningún cliente: algo falló al guardar y se deshizo todo. Vuelve a intentarlo; si se repite, avisa a sistemas.');
        }

        return $importacion->refresh();
    }

    /** Excel con las filas omitidas o con error, y las que se importaron con aviso. */
    public function excelDeProblemas(ClienteImportacion $importacion): Spreadsheet
    {
        $libro = new Spreadsheet();

        $hoja = $libro->getActiveSheet();
        $hoja->setTitle('Omitidos y errores');
        $this->llenarHoja($hoja, ['Fila del Excel', 'ID origen', 'Nombre', 'Teléfono', 'Resultado', 'Motivo'],
            array_map(fn ($p) => [$p['fila'], $p['id_origen'], $p['nombre'], $p['telefono'],
                $p['resultado'] === 'error' ? 'Error' : 'Omitido por duplicado', $p['motivo']], $importacion->problemas()));

        $avisos = $libro->createSheet();
        $avisos->setTitle('Importados con aviso');
        $this->llenarHoja($avisos, ['Fila del Excel', 'ID origen', 'Nombre', 'Teléfono', 'Qué revisar'],
            array_map(fn ($a) => [$a['fila'], $a['id_origen'], $a['nombre'], $a['telefono'], implode(' · ', $a['avisos'])], $importacion->avisos()));

        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    /** Encabezados oficiales, en el orden de la hoja. */
    public const ENCABEZADOS = [
        'ID origen', 'Tipo', 'Nombre', 'Apellido', 'Teléfono', 'RFC', 'Correo', 'Asesor de ventas (original)',
        'Tipo de equipo', 'Congreso', 'Recibe promoción', 'Estado (sugerido por lada)', 'Municipio', 'Colonia',
        'Código postal', 'Calle y número', 'Comentarios', 'Nombre original',
    ];

    /** Libro vacío con la hoja «Para importar» y sus encabezados (teléfono y CP como texto). */
    public function plantilla(array $filas = []): Spreadsheet
    {
        $libro = new Spreadsheet();
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle(self::HOJA);
        $this->llenarHoja($hoja, self::ENCABEZADOS, $filas);
        // Teléfono (E), ID (A) y CP (O) como texto aun en las filas nuevas.
        foreach (['A', 'E', 'O'] as $col) {
            $hoja->getStyle("{$col}2:{$col}".(self::MAX_FILAS + 1))->getNumberFormat()->setFormatCode('@');
        }

        return $libro;
    }

    // ------------------------------------------------------------------
    // Lectura
    // ------------------------------------------------------------------

    /**
     * Las filas de la hoja «Para importar» como [número de fila => [campo => texto]].
     * Las filas totalmente vacías se saltan.
     *
     * @return array{0: array<int, array<string, string>>, 1: array<int, string>}
     */
    private function leer(string $ruta): array
    {
        try {
            $lector = IOFactory::createReaderForFile($ruta);
        } catch (Throwable) {
            throw new ImportacionInvalida('El archivo no es un Excel válido. Súbelo en formato .xlsx.');
        }

        $lector->setReadDataOnly(true);

        $hojas = method_exists($lector, 'listWorksheetNames') ? $lector->listWorksheetNames($ruta) : [];
        $nombreHoja = collect($hojas)->first(fn ($h) => $this->normalizar($h) === $this->normalizar(self::HOJA));

        if (! $nombreHoja) {
            throw new ImportacionInvalida('El archivo no tiene la hoja «'.self::HOJA.'». Hojas que trae: '.(implode(', ', $hojas) ?: 'ninguna').'.');
        }

        $lector->setLoadSheetsOnly([$nombreHoja]);
        $hoja = $lector->load($ruta)->getSheetByName($nombreHoja);

        $ultimaFila = $hoja->getHighestDataRow();
        $ultimaCol = $hoja->getHighestDataColumn();

        if ($ultimaFila - 1 > self::MAX_FILAS * 2) {
            throw new ImportacionInvalida('El archivo trae más de '.number_format(self::MAX_FILAS).' filas. Divídelo en varios archivos.');
        }

        $tabla = $hoja->rangeToArray("A1:{$ultimaCol}{$ultimaFila}", null, true, false, false);
        $encabezados = array_shift($tabla) ?? [];

        // Columna → campo, según el encabezado.
        $mapa = [];
        $ignoradas = [];
        foreach ($encabezados as $i => $titulo) {
            $clave = trim((string) preg_replace('/\s*\(.*?\)\s*/', ' ', $this->normalizar((string) $titulo)));
            if ($clave === '') {
                continue;
            }
            if (isset(self::COLUMNAS[$clave]) && ! in_array(self::COLUMNAS[$clave], $mapa, true)) {
                $mapa[$i] = self::COLUMNAS[$clave];
            } else {
                $ignoradas[] = trim((string) $titulo);
            }
        }

        $faltan = array_diff_key(self::OBLIGATORIAS, array_flip($mapa));
        if ($faltan) {
            throw new ImportacionInvalida('A la hoja «'.self::HOJA.'» le falta la columna '.implode(' y ', $faltan).'. Revisa que la primera fila tenga los encabezados.');
        }

        $filas = [];
        foreach ($tabla as $i => $valores) {
            $celdas = array_fill_keys(array_values(self::COLUMNAS), '');
            foreach ($mapa as $col => $campo) {
                $celdas[$campo] = $this->texto($valores[$col] ?? null);
            }
            if (implode('', $celdas) === '') {
                continue;
            }
            $filas[$i + 2] = $celdas; // +2: la fila 1 son los encabezados y Excel cuenta desde 1.
        }

        if (! $filas) {
            throw new ImportacionInvalida('La hoja «'.self::HOJA.'» no tiene clientes debajo de los encabezados.');
        }

        if (count($filas) > self::MAX_FILAS) {
            throw new ImportacionInvalida('El archivo trae '.number_format(count($filas)).' clientes y el máximo es '.number_format(self::MAX_FILAS).'. Divídelo en varios archivos.');
        }

        return [$filas, $ignoradas];
    }

    /** Lo que trae una celda, como texto. Los números enteros salen sin ".0" ni notación científica. */
    private function texto(mixed $valor): string
    {
        return match (true) {
            $valor === null => '',
            is_bool($valor) => $valor ? 'Sí' : 'No',
            is_float($valor) && floor($valor) === $valor => sprintf('%.0f', $valor),
            default => trim(preg_replace('/\s+/u', ' ', (string) $valor)),
        };
    }

    // ------------------------------------------------------------------
    // Revisión de una fila
    // ------------------------------------------------------------------

    private function revisarFila(int $numero, array $c): array
    {
        $avisos = [];
        $errores = [];

        $nombre = $c['nombre'];
        $apellido = in_array($c['apellido'], ['', '-', '—', '.'], true) ? null : $c['apellido'];
        $mostrar = trim($nombre.' '.$apellido) ?: '(sin nombre)';

        if ($nombre === '') {
            $errores[] = 'Falta el nombre.';
        } elseif (mb_strlen($nombre) > 255) {
            $errores[] = 'El nombre pasa de 255 caracteres.';
        }
        if ($apellido !== null && mb_strlen($apellido) > 255) {
            $errores[] = 'El apellido pasa de 255 caracteres.';
        }

        // Teléfono: igual que el formulario, 10 dígitos. Se acepta con lada 52 / 521 delante.
        $tel = preg_replace('/\D+/', '', $c['telefono']);
        if (strlen($tel) === 12 && str_starts_with($tel, '52')) {
            $tel = substr($tel, 2);
        } elseif (strlen($tel) === 13 && str_starts_with($tel, '521')) {
            $tel = substr($tel, 3);
        }
        if ($tel === '') {
            $errores[] = 'Falta el teléfono.';
        } elseif (strlen($tel) !== 10) {
            $errores[] = 'El teléfono debe tener 10 dígitos (trae '.strlen($tel).').';
        }

        $etapa = match ($this->normalizar($c['tipo'])) {
            '', 'cliente', 'clientes' => 'cliente',
            'prospecto', 'prospectos' => 'prospecto',
            default => null,
        };
        if (! $etapa) {
            $errores[] = "Tipo «{$c['tipo']}»: debe ser Cliente o Prospecto.";
        }

        $rfc = mb_strtoupper(str_replace(' ', '', $c['rfc'])) ?: null;
        if ($rfc !== null && mb_strlen($rfc) > 13) {
            $errores[] = 'El RFC pasa de 13 caracteres.';
        }

        $correo = mb_strtolower($c['correo']) ?: null;
        if ($correo !== null && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $avisos[] = "Correo «{$c['correo']}» no es válido: se dejó vacío.";
            $correo = null;
        }

        $asesorId = null;
        if ($c['asesor'] !== '') {
            $asesorId = $this->asesores[$this->normalizar($c['asesor'])] ?? null;
            if (! $asesorId) {
                $avisos[] = "No hay un usuario llamado «{$c['asesor']}»: queda sin asesor.";
            }
        }

        $categoriaId = null;
        $tipoEquipo = $this->normalizar($c['tipo_equipo']);
        if ($tipoEquipo !== '' && $tipoEquipo !== 'sin tipo de equipo') {
            $categoriaId = $this->tipos[$tipoEquipo] ?? null;
            if (! $categoriaId) {
                $avisos[] = "No existe el tipo de equipo «{$c['tipo_equipo']}»: queda sin tipo de equipo.";
            }
        }

        $congresoId = null;
        if ($c['congreso'] !== '' && ! in_array($this->normalizar($c['congreso']), ['sin congreso', 'ninguno', 'no'], true)) {
            $congresoId = $this->congresos[$this->normalizar($c['congreso'])] ?? null;
            if (! $congresoId) {
                $avisos[] = "No existe el congreso «{$c['congreso']}»: queda sin congreso.";
            }
        }

        $promo = match ($this->normalizar($c['promocion'])) {
            'si', 's', '1', 'true', 'x', 'yes' => true,
            '', 'no', 'n', '0', 'false' => false,
            default => null,
        };
        if ($promo === null) {
            $avisos[] = "Recibe promoción «{$c['promocion']}» no es Sí ni No: se dejó en No.";
            $promo = false;
        }

        $estado = null;
        if ($c['estado'] !== '') {
            $estado = $this->estados[$this->normalizar($c['estado'])] ?? null;
            if (! $estado) {
                $avisos[] = "El estado «{$c['estado']}» no está en el catálogo: se dejó vacío.";
            }
        }

        $municipio = mb_substr($c['municipio'], 0, 120) ?: null;
        if ($municipio && $estado) {
            $lista = $this->municipiosDe($estado);
            // Si INEGI no respondió no hay contra qué comparar: se guarda como viene.
            if ($lista) {
                $oficial = $lista[$this->normalizar($municipio)] ?? null;
                if ($oficial) {
                    $municipio = $oficial;
                } else {
                    $avisos[] = "El municipio «{$municipio}» no aparece en {$estado}: revísalo.";
                }
            }
        }

        $cp = preg_replace('/\D+/', '', $c['codigo_postal']);
        if (strlen($cp) === 4) {
            $cp = '0'.$cp; // Excel le quita el cero a "01000".
        }
        if ($cp !== '' && strlen($cp) !== 5) {
            $avisos[] = "El código postal «{$c['codigo_postal']}» no son 5 números: se dejó vacío.";
            $cp = '';
        }

        $colonia = mb_substr($c['colonia'], 0, 150) ?: null;
        $calle = mb_substr($c['calle'], 0, 200) ?: null;

        $comentarios = array_filter([$c['comentarios']]);
        if ($c['nombre_original'] !== '' && $this->normalizar($c['nombre_original']) !== $this->normalizar($mostrar)) {
            $comentarios[] = 'Nombre original: '.$c['nombre_original'];
        }

        $incompleto = ! $estado || ! $municipio;

        $partes = ['estado' => $estado, 'municipio' => $municipio, 'colonia' => $colonia, 'codigo_postal' => $cp ?: null, 'calle' => $calle];
        $direccion = $this->registro->armarDireccion($partes) ?: null;

        return [
            'fila' => $numero,
            'id_origen' => $c['legacy_id'],
            'nombre' => $mostrar,
            'telefono' => $tel ?: $c['telefono'],
            'etapa' => $etapa,
            'estado' => $estado,
            'municipio' => $municipio,
            'asesor' => $asesorId ? $c['asesor'] : null,
            'resultado' => $errores ? 'error' : 'crear',
            'motivo' => $errores ? implode(' ', $errores) : null,
            'avisos' => $avisos,
            'incompleto' => $incompleto,
            'datos' => $errores ? null : [
                'legacy_id' => mb_substr($c['legacy_id'], 0, 64) ?: null,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'telefono' => $tel,
                'rfc' => $rfc,
                'gmail' => $correo,
                'direccion' => $direccion,
                'comentarios' => $comentarios ? implode("\n", $comentarios) : null,
                'congreso_id' => $congresoId,
                'como_conocio' => null,
                'categoria_id' => $categoriaId,
                'recibe_promocion' => $promo,
                'etapa' => $etapa,
                'asesor_id' => $asesorId,
            ] + $partes,
        ];
    }

    // ------------------------------------------------------------------
    // Apoyos
    // ------------------------------------------------------------------

    /** Totales y detalle que se guardan en la bitácora. */
    private function resumen(array $a): array
    {
        $corta = fn ($r) => ['fila' => $r['fila'], 'id_origen' => $r['id_origen'], 'nombre' => $r['nombre'], 'telefono' => $r['telefono']];

        return [
            'total_filas' => $a['total'],
            'duplicados' => $a['duplicados'],
            'errores' => $a['errores'],
            'incompletos' => $a['incompletos'],
            'detalle' => [
                'por_crear' => $a['por_crear'],
                'ignoradas' => $a['ignoradas'],
                'muestra' => array_map(fn ($r) => array_diff_key($r, ['datos' => true]), array_slice($a['filas'], 0, self::MUESTRA)),
                'problemas' => array_values(array_map(fn ($r) => $corta($r) + ['resultado' => $r['resultado'], 'motivo' => $r['motivo']],
                    array_filter($a['filas'], fn ($r) => $r['resultado'] !== 'crear'))),
                'avisos' => array_values(array_map(fn ($r) => $corta($r) + ['avisos' => array_merge($r['avisos'], $r['incompleto'] ? ['Datos incompletos: falta estado o municipio.'] : [])],
                    array_filter($a['filas'], fn ($r) => $r['resultado'] === 'crear' && ($r['avisos'] || $r['incompleto'])))),
            ],
        ];
    }

    private function cargarCatalogos(): void
    {
        $porNombre = fn ($lista) => collect($lista)->mapWithKeys(fn ($id, $nombre) => [$this->normalizar((string) $nombre) => $id])->all();

        $this->tipos = $porNombre(EquipmentType::query()->orderByDesc('id')->pluck('id', 'name'));
        $this->congresos = $porNombre(Congress::query()->orderByDesc('id')->pluck('id', 'nombre'));
        // Si dos usuarios se llaman igual, gana el más antiguo.
        $this->asesores = $porNombre(User::query()->orderByDesc('id')->pluck('id', 'name'));

        $this->estados = [];
        foreach (Mexico::ESTADOS as $oficial) {
            $this->estados[$this->normalizar($oficial)] = $oficial;
            // "Michoacán", "Veracruz", "Coahuila" sin el apellido oficial.
            $corto = preg_replace('/ de (Ocampo|Ignacio de la Llave|Zaragoza)$/u', '', $oficial);
            $this->estados[$this->normalizar($corto)] = $oficial;
        }
        foreach (['estado de mexico', 'edo de mexico', 'edo. de mexico', 'edomex', 'edo mex', 'edo. mex'] as $alias) {
            $this->estados[$alias] = Mexico::ESTADOS['15'];
        }
        foreach (['cdmx', 'distrito federal', 'df', 'd.f.', 'ciudad de mexico'] as $alias) {
            $this->estados[$alias] = Mexico::ESTADOS['09'];
        }

        $this->municipios = [];
    }

    /** @return array<string, string> municipio normalizado → nombre oficial */
    private function municipiosDe(string $estado): array
    {
        return $this->municipios[$estado] ??= collect(Mexico::municipios($estado))
            ->mapWithKeys(fn ($m) => [$this->normalizar($m) => $m])->all();
    }

    /** "  José  MARÍA " → "jose maria": para comparar sin importar acentos ni mayúsculas. */
    private function normalizar(string $texto): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower(Str::ascii($texto))));
    }

    private function llenarHoja($hoja, array $titulos, array $filas): void
    {
        $hoja->fromArray($titulos, null, 'A1');
        $hoja->getStyle('A1:'.chr(64 + count($titulos)).'1')->getFont()->setBold(true);

        foreach ($filas as $i => $fila) {
            foreach (array_values($fila) as $col => $valor) {
                // Todo como texto: así el teléfono y el ID no pierden ceros ni salen en notación científica.
                $hoja->setCellValueExplicit([$col + 1, $i + 2], (string) $valor, DataType::TYPE_STRING);
            }
        }

        foreach (range(1, count($titulos)) as $col) {
            $hoja->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        $hoja->freezePane('A2');
    }
}

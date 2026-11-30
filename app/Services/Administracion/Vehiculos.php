<?php

namespace App\Services\Administracion;

use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Alta y búsqueda de vehículos de la empresa (con fotos y documentos).
 * Lo usan la pantalla de Vehículos y la API. Combustible y mantenimiento
 * son de Logística.
 */
class Vehiculos
{
    private const CARPETA_FOTOS = 'vehiculos/fotos';
    private const CARPETA_DOCS = 'vehiculos/documentos';

    public const DOCUMENTOS = [
        'circulation_card_doc',
        'verification_doc',
        'tenancy_doc',
        'insurance_doc',
    ];

    public const ESTADOS = [
        Vehicle::STATUS_ACTIVE => 'Activo',
        Vehicle::STATUS_MAINTENANCE => 'En mantenimiento',
        Vehicle::STATUS_INACTIVE => 'Inactivo',
    ];

    public static function reglasAlta(): array
    {
        return [
            'plate_number' => ['required', 'string', 'max:20', 'unique:vehicles,plate_number'],
            'vin' => ['nullable', 'string', 'max:50'],
            'brand' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
            'color' => ['nullable', 'string', 'max:50'],
            'insurance_policy_number' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,maintenance,inactive'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'circulation_card_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'verification_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'tenancy_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'insurance_doc' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ];
    }

    /**
     * Reglas para editar: lo mismo que el alta, pero la placa puede ser la
     * suya, y se pueden quitar fotos y documentos que ya tenía.
     */
    public static function reglasEdicion(Vehicle $vehicle): array
    {
        return [
            ...self::reglasAlta(),
            'plate_number' => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($vehicle->id)],
            'status' => ['required', 'string', 'in:active,maintenance,inactive'],
            'quitar_fotos' => ['nullable', 'array'],
            'quitar_fotos.*' => ['string'],
            'quitar_docs' => ['nullable', 'array'],
            'quitar_docs.*' => ['string', Rule::in(self::DOCUMENTOS)],
        ];
    }

    /**
     * Guarda los cambios: datos, fotos (quita las marcadas y suma las nuevas,
     * hasta 10) y documentos (uno nuevo reemplaza al anterior).
     */
    public function actualizar(Vehicle $vehicle, array $data, Request $request): Vehicle
    {
        $quitarFotos = array_values(array_intersect((array) ($data['quitar_fotos'] ?? []), $vehicle->photos ?? []));
        $fotos = array_values(array_diff($vehicle->photos ?? [], $quitarFotos));
        $nuevas = collect((array) $request->file('photos', []));

        if (count($fotos) + $nuevas->count() > 10) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'photos' => 'Máximo 10 fotos por vehículo. Ya tiene '.count($fotos).'; quita alguna antes de subir más.',
            ]);
        }

        $borrar = $quitarFotos;
        $data['photos'] = [...$fotos, ...$nuevas->map(fn ($f) => $f->store(self::CARPETA_FOTOS, 'public'))->all()];

        foreach (self::DOCUMENTOS as $campo) {
            if ($request->hasFile($campo)) {
                if ($vehicle->{$campo}) {
                    $borrar[] = $vehicle->{$campo};
                }
                $data[$campo] = $request->file($campo)->store(self::CARPETA_DOCS, 'public');
            } elseif (in_array($campo, (array) ($data['quitar_docs'] ?? []), true)) {
                if ($vehicle->{$campo}) {
                    $borrar[] = $vehicle->{$campo};
                }
                $data[$campo] = null;
            } else {
                unset($data[$campo]);
            }
        }
        unset($data['quitar_fotos'], $data['quitar_docs']);

        $vehicle->update($data);

        // Los archivos se borran ya guardado el cambio: si algo falla antes, no se pierden.
        Storage::disk('public')->delete(array_filter($borrar));

        return $vehicle;
    }

    /** Cuántos registros de historia tiene el vehículo, por tipo (solo los que tienen). */
    public function historial(Vehicle $vehicle): array
    {
        $tablas = [
            'cargas de combustible' => 'vehiculo_combustible',
            'mantenimientos' => 'vehiculo_mantenimientos',
            'rutas de entrega' => 'rutas',
            'viáticos' => 'viatics',
            'viajes' => 'trips',
        ];

        $conteos = [];
        foreach ($tablas as $que => $tabla) {
            // Alguna tabla puede no existir todavía en un servidor (migración pendiente).
            if (\Illuminate\Support\Facades\Schema::hasTable($tabla) && \Illuminate\Support\Facades\Schema::hasColumn($tabla, 'vehicle_id')) {
                $conteos[$que] = DB::table($tabla)->where('vehicle_id', $vehicle->id)->count();
            }
        }

        return array_filter($conteos);
    }

    /**
     * Por qué no se puede eliminar, o null si se puede. Con historia no se
     * borra: la base de datos se llevaría sus cargas de combustible y
     * mantenimientos, y los viáticos y rutas se quedarían sin vehículo.
     */
    public function motivoParaNoEliminar(Vehicle $vehicle): ?string
    {
        $historia = $this->historial($vehicle);
        if (! $historia) {
            return null;
        }

        $texto = collect($historia)->map(fn ($n, $que) => $n.' '.$que)->implode(', ');

        return 'No se puede eliminar porque tiene historial ('.$texto.'). Cámbialo a «Inactivo» para que ya no se use y se conserve su historia.';
    }

    /** Elimina el vehículo sin historia, con sus fotos y documentos. */
    public function eliminar(Vehicle $vehicle): void
    {
        if ($motivo = $this->motivoParaNoEliminar($vehicle)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['vehiculo' => $motivo]);
        }

        $archivos = array_filter([...($vehicle->photos ?? []), ...array_map(fn ($c) => $vehicle->{$c}, self::DOCUMENTOS)]);
        $vehicle->delete();
        Storage::disk('public')->delete($archivos);
    }

    /** Eliminación definitiva para vehículos de prueba, incluida su historia. */
    public function eliminarConHistorial(Vehicle $vehicle): void
    {
        $archivos = array_filter([
            ...($vehicle->photos ?? []),
            ...array_map(fn ($c) => $vehicle->{$c}, self::DOCUMENTOS),
        ]);

        DB::transaction(function () use ($vehicle): void {
            foreach (['vehiculo_combustible', 'vehiculo_mantenimientos', 'rutas', 'viatics', 'trips'] as $tabla) {
                if (\Illuminate\Support\Facades\Schema::hasTable($tabla)
                    && \Illuminate\Support\Facades\Schema::hasColumn($tabla, 'vehicle_id')) {
                    DB::table($tabla)->where('vehicle_id', $vehicle->id)->delete();
                }
            }

            $vehicle->delete();
        });

        Storage::disk('public')->delete($archivos);
    }

    /** Búsqueda por placa, marca, modelo o VIN, y filtro por estado. */
    public function consulta(?string $buscar, ?string $estado): Builder
    {
        $query = Vehicle::query();

        if ($buscar) {
            $query->where(function ($q) use ($buscar) {
                $q->where('plate_number', 'like', "%{$buscar}%")
                    ->orWhere('brand', 'like', "%{$buscar}%")
                    ->orWhere('model', 'like', "%{$buscar}%")
                    ->orWhere('vin', 'like', "%{$buscar}%");
            });
        }

        if ($estado) {
            $query->where('status', $estado);
        }

        return $query;
    }

    /** Registra el vehículo con las fotos y documentos que vengan en la petición. */
    public function registrar(array $data, Request $request): Vehicle
    {
        $data['photos'] = collect((array) $request->file('photos', []))
            ->map(fn ($foto) => $foto->store(self::CARPETA_FOTOS, 'public'))
            ->values()
            ->all();

        foreach (self::DOCUMENTOS as $campo) {
            if ($request->hasFile($campo)) {
                $data[$campo] = $request->file($campo)->store(self::CARPETA_DOCS, 'public');
            } else {
                unset($data[$campo]);
            }
        }

        return Vehicle::create($data);
    }
}

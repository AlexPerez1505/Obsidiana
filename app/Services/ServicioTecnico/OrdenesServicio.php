<?php

namespace App\Services\ServicioTecnico;

use App\Models\ClienteContacto;
use App\Models\Customer;
use App\Models\EquipmentType;
use App\Models\EquipoCliente;
use App\Models\Garantia;
use App\Models\OrdenServicio;
use App\Models\OrdenServicioEvidencia;
use App\Models\OrdenServicioEvento;
use App\Models\PresupuestoServicio;
use App\Models\User;
use App\Notifications\OrdenServicioAsignada;
use App\Notifications\OrdenServicioAviso;
use App\Notifications\OrdenServicioCliente;
use App\Services\Almacen\TomaDeRefacciones;
use App\Support\Destinatarios;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Todo lo que le pasa a una orden de servicio técnico pasa por aquí: así la
 * web (y después la API) aplican las mismas reglas de estado, la bitácora
 * se escribe siempre y los avisos salen igual venga de donde venga.
 */
class OrdenesServicio
{
    public const DISCO = 'local';

    /** Estados en los que el equipo sigue en el taller (no se le abre otra orden). */
    public const ABIERTAS = [
        OrdenServicio::RECIBIDA, OrdenServicio::ASIGNADA, OrdenServicio::EN_DIAGNOSTICO, OrdenServicio::DIAGNOSTICO_PUBLICADO,
        OrdenServicio::ESPERANDO_DECISION, OrdenServicio::APROBADA, OrdenServicio::RECHAZADA, OrdenServicio::EN_REPARACION,
        OrdenServicio::ESPERA_REFACCION, OrdenServicio::AMPLIACION_PENDIENTE, OrdenServicio::EN_VALIDACION, OrdenServicio::LISTA_DEVOLUCION,
    ];

    /* ------------------------------- Recepción ------------------------------ */

    /**
     * Da de alta la orden con su equipo (del expediente o nuevo), el contacto
     * y las fotos de recepción. Todo en una transacción: si algo falla no
     * queda una orden a medias ni un folio quemado.
     *
     * @param  array<int, UploadedFile>  $fotos
     */
    public function recibir(array $d, array $fotos, User $quien): OrdenServicio
    {
        $cliente = Customer::findOrFail($d['customer_id']);

        $guardados = [];
        try {
            $orden = DB::transaction(function () use ($d, $fotos, $quien, $cliente, &$guardados) {
                $contacto = $this->contacto($cliente, $d);
                $equipo = $this->equipo($cliente, $d);

                $abierta = OrdenServicio::query()->where('equipo_cliente_id', $equipo->id)
                    ->whereIn('estado', self::ABIERTAS)->value('folio');
                if ($abierta) {
                    throw ValidationException::withMessages(['serie' => "Este equipo ya tiene abierta la orden {$abierta}."]);
                }

                $orden = OrdenServicio::create([
                    'folio' => OrdenServicio::siguienteFolio(),
                    'customer_id' => $cliente->id,
                    'contacto_id' => $contacto?->id,
                    'equipo_cliente_id' => $equipo->id,
                    'estado' => OrdenServicio::RECIBIDA,
                    'recibida_por' => $quien->id,
                    'recibida_en' => now(),
                    'llegada' => $d['llegada'],
                    'paqueteria_entrada' => $d['llegada'] === 'paqueteria' ? ($d['paqueteria_entrada'] ?? null) : null,
                    'guia_entrada' => $d['llegada'] === 'paqueteria' ? Str::upper(trim((string) ($d['guia_entrada'] ?? ''))) ?: null : null,
                    'falla_reportada' => $d['falla_reportada'],
                    'condicion_fisica' => $d['condicion_fisica'] ?? null,
                    'accesorios' => [
                        'marcados' => array_values(array_intersect($d['accesorios'] ?? [], array_keys(OrdenServicio::ACCESORIOS))),
                        'otros' => trim((string) ($d['accesorios_otros'] ?? '')) ?: null,
                    ],
                    'acepta_cargo_diagnostico' => (bool) ($d['acepta_cargo_diagnostico'] ?? false),
                    'cargo_diagnostico' => ! empty($d['acepta_cargo_diagnostico']) ? ($d['cargo_diagnostico'] ?? null) : null,
                    'actualizada_cliente_en' => now(),
                ]);

                foreach ($fotos as $foto) {
                    $guardados[] = $this->guardarArchivo($orden, $foto, 'recepcion', true, $quien)->path;
                }

                $llegada = $orden->llegada === 'paqueteria'
                    ? 'por paquetería'.($orden->guia_entrada ? ' (guía '.$orden->guia_entrada.')' : '')
                    : 'en nuestras instalaciones';
                $this->evento($orden, $quien, 'recepcion', null, OrdenServicio::RECIBIDA,
                    'Recibimos tu equipo '.$llegada.'.', true);

                return $orden;
            });
        } catch (Throwable $e) {
            // Las fotos que alcanzaron a guardarse no deben quedar huérfanas.
            Storage::disk(self::DISCO)->delete($guardados);
            throw $e;
        }

        $this->avisarCliente($orden, 'recibida');
        $this->avisarEquipo($orden, 'st.asignar', 'Equipo por asignar · '.$orden->folio,
            $orden->equipoTexto().' de '.$orden->clienteTexto().'. Asigna un ingeniero para el diagnóstico.', $quien);

        return $orden;
    }

    /**
     * Corrige los datos de la recepción: cliente, contacto, equipo (tipo,
     * marca, modelo, serie, inventario), cómo llegó, falla, condición,
     * accesorios y cargo de diagnóstico. Lo que cambió queda en la bitácora
     * interna con el nombre de quien lo editó.
     */
    public function actualizarRecepcion(OrdenServicio $orden, array $d, User $quien): OrdenServicio
    {
        $this->exigir(! in_array($orden->estado, [OrdenServicio::ENTREGADA, OrdenServicio::CANCELADA], true),
            'Esta orden ya está cerrada: no se puede editar.');

        $cliente = Customer::findOrFail($d['customer_id']);
        $cambiaCliente = (int) $cliente->id !== (int) $orden->customer_id;
        if ($cambiaCliente) {
            $this->exigir(! $orden->venta()->exists(), 'Esta orden ya tiene venta generada: no se le puede cambiar el cliente.', 'customer_id');
        }

        DB::transaction(function () use ($orden, $d, $quien, $cliente, $cambiaCliente) {
            $antes = $this->fotoRecepcion($orden);

            $equipo = $orden->equipo;
            if ($cambiaCliente && $equipo) {
                // El equipo se pasa al expediente del cliente correcto; si ya
                // tenía otras órdenes con el anterior, se copia para no moverlas.
                if ($equipo->ordenes()->whereKeyNot($orden->id)->exists()) {
                    $equipo = $equipo->replicate(['garantia_id']);
                }
                $equipo->customer_id = $cliente->id;
            }

            $serie = Str::upper(trim((string) ($d['serie'] ?? ''))) ?: null;
            if ($serie) {
                $otro = EquipoCliente::where('customer_id', $cliente->id)->where('serie', $serie)
                    ->when($equipo?->exists, fn ($q) => $q->whereKeyNot($equipo->id))->value('id');
                $this->exigir(! $otro, 'Ese número de serie ya es de otro equipo de este cliente.', 'serie');
            }

            $tipo = trim((string) ($d['tipo'] ?? ''));
            if ($tipo === '' && ! empty($d['equipment_type_id'])) {
                $tipo = (string) EquipmentType::whereKey($d['equipment_type_id'])->value('name');
            }
            $this->exigir($tipo !== '' || filled($equipo?->tipo), 'Indica el tipo de equipo.', 'tipo');

            $equipo ??= new EquipoCliente(['customer_id' => $cliente->id]);
            $equipo->fill([
                'equipment_type_id' => $d['equipment_type_id'] ?? null,
                'tipo' => $tipo ?: $equipo->tipo,
                'marca' => trim((string) ($d['marca'] ?? '')) ?: null,
                'modelo' => trim((string) ($d['modelo'] ?? '')) ?: null,
                'serie' => $serie,
                'inventario_cliente' => trim((string) ($d['inventario_cliente'] ?? '')) ?: null,
            ])->save();

            if ($serie && ! $equipo->garantia_id) {
                $garantia = Garantia::query()->where('no_serie', $serie)->where('estado', '!=', 'anulada')->latest('id')->value('id');
                if ($garantia) {
                    $equipo->update(['garantia_id' => $garantia]);
                }
            }

            $contacto = $this->contacto($cliente, $d);
            $paq = $d['llegada'] === 'paqueteria';

            $orden->update([
                'customer_id' => $cliente->id,
                'contacto_id' => $contacto?->id,
                'equipo_cliente_id' => $equipo->id,
                'llegada' => $d['llegada'],
                'paqueteria_entrada' => $paq ? (trim((string) ($d['paqueteria_entrada'] ?? '')) ?: null) : null,
                'guia_entrada' => $paq ? (Str::upper(trim((string) ($d['guia_entrada'] ?? ''))) ?: null) : null,
                'falla_reportada' => $d['falla_reportada'],
                'condicion_fisica' => $d['condicion_fisica'] ?? null,
                'accesorios' => [
                    'marcados' => array_values(array_intersect($d['accesorios'] ?? [], array_keys(OrdenServicio::ACCESORIOS))),
                    'otros' => trim((string) ($d['accesorios_otros'] ?? '')) ?: null,
                ],
                'acepta_cargo_diagnostico' => (bool) ($d['acepta_cargo_diagnostico'] ?? false),
                'cargo_diagnostico' => ! empty($d['acepta_cargo_diagnostico']) ? ($d['cargo_diagnostico'] ?? null) : null,
            ]);

            $despues = $this->fotoRecepcion($orden->fresh(['customer', 'contacto', 'equipo']));
            $cambios = collect($despues)->filter(fn ($v, $k) => ($antes[$k] ?? null) !== $v)
                ->map(fn ($v, $k) => $k.': «'.($antes[$k] ?? '—').'» → «'.($v ?? '—').'»')->values();

            if ($cambios->isNotEmpty()) {
                $this->evento($orden, $quien, 'recepcion_editada', null, null,
                    'Se corrigieron datos de la recepción. '.Str::limit($cambios->implode(' · '), 1800), false, ['cambios' => $cambios->all()]);
            }
        });

        return $orden->fresh();
    }

    /** Los datos de la recepción en texto, para comparar antes y después de editar. */
    private function fotoRecepcion(OrdenServicio $o): array
    {
        $o->loadMissing(['customer', 'contacto', 'equipo']);

        return [
            'Cliente' => $o->clienteTexto(),
            'Contacto' => $o->contacto?->nombre,
            'Equipo' => $o->equipo ? trim($o->equipo->tipo.' '.$o->equipo->marca.' '.$o->equipo->modelo) : null,
            'Serie' => $o->equipo?->serie,
            'Inventario' => $o->equipo?->inventario_cliente,
            'Llegada' => $o->llegada === 'paqueteria' ? 'Paquetería '.trim($o->paqueteria_entrada.' '.$o->guia_entrada) : 'En persona',
            'Falla' => $o->falla_reportada,
            'Condición' => $o->condicion_fisica,
            'Accesorios' => implode(', ', $o->accesoriosTexto()) ?: null,
            'Cargo de diagnóstico' => $o->acepta_cargo_diagnostico ? '$'.number_format((float) $o->cargo_diagnostico, 2) : 'No',
        ];
    }

    private function contacto(Customer $cliente, array $d): ?ClienteContacto
    {
        if (! empty($d['contacto_id'])) {
            return ClienteContacto::where('customer_id', $cliente->id)->findOrFail($d['contacto_id']);
        }

        $nombre = trim((string) ($d['contacto_nombre'] ?? ''));
        if ($nombre === '') {
            return null;
        }

        return ClienteContacto::create([
            'customer_id' => $cliente->id,
            'nombre' => $nombre,
            'puesto' => $d['contacto_puesto'] ?? null,
            'telefono' => preg_replace('/\D+/', '', (string) ($d['contacto_telefono'] ?? '')) ?: null,
            'correo' => mb_strtolower(trim((string) ($d['contacto_correo'] ?? ''))) ?: null,
            'autoriza' => true,
            'recibe_avisos' => true,
        ]);
    }

    /** Del expediente, o se crea. Una serie conocida del mismo cliente reutiliza su expediente. */
    private function equipo(Customer $cliente, array $d): EquipoCliente
    {
        if (! empty($d['equipo_cliente_id'])) {
            return EquipoCliente::where('customer_id', $cliente->id)->findOrFail($d['equipo_cliente_id']);
        }

        $serie = Str::upper(trim((string) ($d['serie'] ?? ''))) ?: null;
        $tipo = trim((string) ($d['tipo'] ?? ''));
        if ($tipo === '' && ! empty($d['equipment_type_id'])) {
            $tipo = (string) EquipmentType::whereKey($d['equipment_type_id'])->value('name');
        }

        $datos = array_filter([
            'equipment_type_id' => $d['equipment_type_id'] ?? null,
            'tipo' => $tipo ?: null,
            'marca' => trim((string) ($d['marca'] ?? '')) ?: null,
            'modelo' => trim((string) ($d['modelo'] ?? '')) ?: null,
            'inventario_cliente' => trim((string) ($d['inventario_cliente'] ?? '')) ?: null,
        ], fn ($v) => $v !== null);

        $equipo = $serie ? EquipoCliente::where('customer_id', $cliente->id)->where('serie', $serie)->first() : null;

        if ($equipo) {
            $equipo->fill($datos)->save();
        } else {
            if (empty($datos['tipo'])) {
                throw ValidationException::withMessages(['tipo' => 'Indica el tipo de equipo.']);
            }
            $equipo = EquipoCliente::create($datos + ['customer_id' => $cliente->id, 'serie' => $serie]);
        }

        // ¿Lo vendió MediBuy? Su póliza se encuentra por el número de serie.
        if ($serie && ! $equipo->garantia_id) {
            $garantia = Garantia::query()->where('no_serie', $serie)->where('estado', '!=', 'anulada')->latest('id')->value('id');
            if ($garantia) {
                $equipo->update(['garantia_id' => $garantia]);
            }
        }

        return $equipo;
    }

    /* ------------------------------- Asignación ----------------------------- */

    /** Ingenieros a los que se les puede asignar: quien tiene st.diagnosticar. */
    public function ingenieros(): Collection
    {
        return User::query()->where('status', User::STATUS_APPROVED)->orderBy('name')->get()
            ->filter(fn (User $u) => $u->can('st.diagnosticar'))->values();
    }

    public function asignar(OrdenServicio $orden, int $ingenieroId, ?string $nota, User $quien): OrdenServicio
    {
        $this->exigir(! $orden->cancelada() && ! $orden->sin_reparar, 'La orden ya terminó: solo falta devolver el equipo.');
        $ingeniero = $this->ingenieros()->firstWhere('id', $ingenieroId);
        $this->exigir((bool) $ingeniero, 'Elige a un ingeniero con permiso de diagnosticar.', 'ingeniero_id');
        $this->exigir((int) $orden->ingeniero_id !== $ingenieroId, 'La orden ya está asignada a '.$ingeniero->name.'.', 'ingeniero_id');

        $anterior = $orden->ingeniero;

        DB::transaction(function () use ($orden, $ingeniero, $anterior, $nota, $quien) {
            $de = $orden->estado;
            $a = $de === OrdenServicio::RECIBIDA ? OrdenServicio::ASIGNADA : $de;

            $orden->update(['ingeniero_id' => $ingeniero->id, 'estado' => $a]);
            $orden->asignaciones()->create([
                'ingeniero_id' => $ingeniero->id, 'anterior_id' => $anterior?->id, 'asignada_por' => $quien->id, 'nota' => $nota,
            ]);

            $texto = $anterior
                ? "Se reasignó de {$anterior->name} a {$ingeniero->name}."
                : "Se asignó a {$ingeniero->name}.";
            $this->evento($orden, $quien, $anterior ? 'reasignacion' : 'asignacion', $de, $a,
                $texto.($nota ? ' Nota: '.$nota : ''), false, ['ingeniero_id' => $ingeniero->id, 'anterior_id' => $anterior?->id]);

            // El cliente solo se entera de que ya hay quien lo revise (sin nombres).
            if (! $anterior) {
                $this->evento($orden, null, 'en_revision', null, null, 'Un ingeniero fue asignado para revisar tu equipo.', true);
            }
        });

        $this->notificar($ingeniero, new OrdenServicioAsignada($orden->fresh(), $quien, $nota));
        if ($anterior && $anterior->id !== $quien->id) {
            $this->notificar($anterior, new OrdenServicioAviso($orden, 'Se reasignó '.$orden->folio,
                $quien->name.' pasó la orden a '.$ingeniero->name.'. Ya no aparece en tus órdenes.'));
        }

        return $orden->fresh();
    }

    /* ------------------------------ Diagnóstico ----------------------------- */

    public function iniciarDiagnostico(OrdenServicio $orden, User $quien): OrdenServicio
    {
        $this->exigirIngeniero($orden, $quien);
        $this->exigir($orden->estado === OrdenServicio::ASIGNADA, 'El diagnóstico ya se inició o la orden no está asignada.');

        DB::transaction(function () use ($orden, $quien) {
            $orden->update(['estado' => OrdenServicio::EN_DIAGNOSTICO, 'diagnostico_iniciado_en' => now(), 'actualizada_cliente_en' => now()]);
            $this->evento($orden, $quien, 'diagnostico_iniciado', OrdenServicio::ASIGNADA, OrdenServicio::EN_DIAGNOSTICO,
                'Comenzamos la revisión técnica de tu equipo.', true);
        });

        return $orden->fresh();
    }

    /** Guarda lo avanzado del diagnóstico (se puede guardar varias veces antes de publicar). */
    public function guardarDiagnostico(OrdenServicio $orden, array $d, User $quien): OrdenServicio
    {
        $this->exigirIngeniero($orden, $quien);
        $correccion = ! $orden->diagnosticoEditable();
        $this->exigir(! $correccion || $orden->diagnosticoCorregible(), 'Esta orden ya está cerrada: el diagnóstico no se puede cambiar.');

        DB::transaction(function () use ($orden, $d, $quien, $correccion) {
            if ($orden->estado === OrdenServicio::ASIGNADA) {
                $this->iniciarDiagnostico($orden, $quien);
                $orden->refresh();
            }

            $refacciones = collect($d['refacciones'] ?? [])
                ->filter(fn ($r) => filled($r['nombre'] ?? null))
                ->map(fn ($r) => ['nombre' => trim($r['nombre']), 'cantidad' => max(1, (int) ($r['cantidad'] ?? 1)), 'refaccion_id' => $r['refaccion_id'] ?? null])
                ->values()->all();

            $orden->update([
                'falla_confirmada' => $d['falla_confirmada'] ?? null,
                'diagnostico_cliente' => $d['diagnostico_cliente'] ?? null,
                'trabajo_sugerido' => $d['trabajo_sugerido'] ?? null,
                'refacciones_necesarias' => $refacciones,
                'notas_internas' => $d['notas_internas'] ?? null,
            ]);

            $orden->pruebas()->where('etapa', 'diagnostico')->delete();
            foreach ($d['pruebas'] ?? [] as $p) {
                if (blank($p['prueba'] ?? null)) {
                    continue;
                }
                $orden->pruebas()->create([
                    'etapa' => 'diagnostico', 'prueba' => trim($p['prueba']), 'resultado' => $p['resultado'] ?? 'na',
                    'observacion' => $p['observacion'] ?? null, 'user_id' => $quien->id,
                ]);
            }

            if ($correccion) {
                // Ya publicado: lo que ve el cliente se actualiza en su seguimiento.
                $orden->update(['actualizada_cliente_en' => now()]);
                $this->evento($orden, $quien, 'diagnostico_corregido', null, null,
                    'Se corrigió el diagnóstico ya publicado.', false, ['diagnostico' => $orden->diagnostico_cliente, 'trabajo' => $orden->trabajo_sugerido]);
            } else {
                $this->evento($orden, $quien, 'diagnostico_guardado', null, null, 'Se guardó el avance del diagnóstico.');
            }
        });

        return $orden->fresh();
    }

    /** Lo que falta para poder publicar (vacío = se puede). */
    public function faltaParaPublicar(OrdenServicio $orden): array
    {
        $falta = [];
        if (blank($orden->falla_confirmada)) {
            $falta[] = 'la falla confirmada';
        }
        if (blank($orden->diagnostico_cliente)) {
            $falta[] = 'el diagnóstico para el cliente';
        }
        if (blank($orden->trabajo_sugerido)) {
            $falta[] = 'el trabajo que se propone';
        }
        if (! $orden->pruebas()->where('etapa', 'diagnostico')->exists()) {
            $falta[] = 'al menos una prueba realizada';
        }

        return $falta;
    }

    public function publicarDiagnostico(OrdenServicio $orden, User $quien): OrdenServicio
    {
        $this->exigirIngeniero($orden, $quien);
        $this->exigir($orden->estado === OrdenServicio::EN_DIAGNOSTICO, 'Primero inicia y guarda el diagnóstico.');
        $falta = $this->faltaParaPublicar($orden);
        $this->exigir(! $falta, 'Antes de publicar falta: '.implode(', ', $falta).'.');

        DB::transaction(function () use ($orden, $quien) {
            $orden->update([
                'estado' => OrdenServicio::DIAGNOSTICO_PUBLICADO,
                'diagnostico_publicado_en' => now(),
                'actualizada_cliente_en' => now(),
                'siguiente_paso' => null,
            ]);
            $this->evento($orden, $quien, 'diagnostico_publicado', OrdenServicio::EN_DIAGNOSTICO, OrdenServicio::DIAGNOSTICO_PUBLICADO,
                'Publicamos el diagnóstico de tu equipo.', true, ['diagnostico' => $orden->diagnostico_cliente, 'trabajo' => $orden->trabajo_sugerido]);
        });

        $this->avisarCliente($orden, 'diagnostico');
        $this->avisarEncargado($orden, 'st.presupuestar', 'Diagnóstico publicado · '.$orden->folio,
            $quien->name.' publicó el diagnóstico de '.$orden->equipoTexto().'. Sigue el presupuesto.', $quien);

        return $orden->fresh();
    }

    /* ------------------------------- Evidencia ------------------------------ */

    /** @param  array<int, UploadedFile>  $archivos */
    public function agregarEvidencias(OrdenServicio $orden, array $archivos, string $etapa, bool $publica, User $quien, ?string $momento = null): int
    {
        $this->exigir(! $orden->cancelada(), 'La orden está cancelada.');

        foreach ($archivos as $archivo) {
            $this->guardarArchivo($orden, $archivo, $etapa, $publica, $quien, $momento);
        }
        $this->evento($orden, $quien, 'evidencia', null, null, 'Se agregaron '.count($archivos).' archivo(s) de '.$etapa.'.');

        return count($archivos);
    }

    public function cambiarVisibilidad(OrdenServicioEvidencia $evidencia, bool $publica, User $quien): void
    {
        $evidencia->update(['publica' => $publica]);
        $this->evento($evidencia->orden, $quien, 'evidencia_visibilidad', null, null,
            ($publica ? 'Se compartió con el cliente' : 'Se ocultó al cliente').' un archivo ('.($evidencia->nombre ?: 'evidencia').').');
    }

    public function eliminarEvidencia(OrdenServicioEvidencia $evidencia, User $quien): void
    {
        $this->exigir($evidencia->etapa !== 'recepcion' || $quien->can('st.asignar'),
            'Las fotos de recepción solo las quita coordinación: son la prueba de cómo llegó el equipo.');

        $orden = $evidencia->orden;
        Storage::disk(self::DISCO)->delete($evidencia->path);
        $evidencia->delete();
        $this->evento($orden, $quien, 'evidencia_eliminada', null, null, 'Se eliminó un archivo de '.$evidencia->etapa.' ('.($evidencia->nombre ?: 'evidencia').').');
    }

    public function guardarArchivo(OrdenServicio $orden, UploadedFile $archivo, string $etapa, bool $publica, User $quien, ?string $momento = null): OrdenServicioEvidencia
    {
        $ext = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension() ?: 'bin');
        $path = $archivo->storeAs('servicio-tecnico/'.$orden->id, $etapa.'-'.Str::uuid().'.'.$ext, self::DISCO);

        return $orden->evidencias()->create([
            'etapa' => $etapa,
            'momento' => $momento,
            'path' => $path,
            'nombre' => mb_substr($archivo->getClientOriginalName(), 0, 255),
            'mime' => $archivo->getMimeType(),
            'publica' => $publica,
            'user_id' => $quien->id,
        ]);
    }

    /* ------------------------------- Cancelar ------------------------------- */

    /** Cancela la orden: el proceso termina ahí y el equipo queda solo por devolver. */
    public function cancelar(OrdenServicio $orden, string $motivo, User $quien, bool $regresarRefacciones = false): OrdenServicio
    {
        DB::transaction(function () use ($orden, $motivo, $quien, $regresarRefacciones) {
            // Presupuestos antes que la orden: el mismo orden de candados que al decidir.
            $orden->presupuestos()->lockForUpdate()->get();
            $de = OrdenServicio::query()->lockForUpdate()->findOrFail($orden->id);
            $this->exigir($de->cancelable(), 'Esta orden ya no se puede cancelar.');

            $orden->refresh();
            $orden->update(['motivo_cancelacion' => $motivo]);
            $this->evento($orden, $quien, 'cancelada', $de->estado, OrdenServicio::LISTA_DEVOLUCION, 'Se canceló la orden. Motivo: '.$motivo, true);
            $this->terminarSinReparar($orden, $motivo, $quien, $regresarRefacciones);
        });

        $orden->refresh();
        $titulo = 'Orden cancelada · '.$orden->folio;
        $texto = $orden->equipoTexto().': el proceso terminó, solo falta devolver el equipo. Motivo: '.Str::limit($motivo, 160);
        $this->avisarCliente($orden, 'lista');
        $this->avisarEncargado($orden, 'st.asignar', $titulo, $texto, $quien, ingeniero: true);

        return $orden;
    }

    /**
     * Termina el proceso sin reparar (se canceló o el cliente no aprobó):
     * lista para devolución. Si no se acordó cargo de diagnóstico queda sin
     * cargos de una vez; si se acordó, se decide cobrarlo o no al devolver.
     * Las refacciones que salieron del inventario regresan al stock solo si
     * quien la termina lo confirma (pueden haberse quedado instaladas).
     * Se llama dentro de la transacción de quien la termina.
     */
    public function terminarSinReparar(OrdenServicio $orden, string $motivo, ?User $quien = null, bool $regresarRefacciones = false): void
    {
        // Lo que el cliente tenía por responder ya no se puede aprobar.
        $orden->presupuestos()->whereIn('estado', [PresupuestoServicio::ENVIADO, PresupuestoServicio::VENCIDO])
            ->update(['estado' => PresupuestoServicio::CANCELADO]);

        if ($regresarRefacciones) {
            foreach ($orden->load('trabajos')->refaccionesDeInventario() as $t) {
                app(TomaDeRefacciones::class)->devolver($t->origen, $t->refaccion_id, $t->cantidad);
                $t->delete();
                $this->evento($orden, $quien, 'refaccion_regresada', null, null, 'Regresó al inventario: '.(int) $t->cantidad.' × '.$t->descripcion);
            }
            $orden->unsetRelation('trabajos');
        }

        $conCargo = $orden->acepta_cargo_diagnostico && (float) $orden->cargo_diagnostico > 0;

        $orden->update([
            'estado' => OrdenServicio::LISTA_DEVOLUCION,
            'sin_reparar' => true,
            'motivo_sin_reparar' => $motivo,
            'lista_devolucion_en' => now(),
            'espera_motivo' => null,
            'espera_fecha_estimada' => null,
            'siguiente_paso' => null,
            'actualizada_cliente_en' => now(),
        ] + ($conCargo ? [] : ['sin_cargos' => true, 'motivo_sin_cargos' => 'Se devuelve sin reparar y no se acordó cargo de diagnóstico.']));

        $this->evento($orden, null, 'devolucion_sin_reparar', null, null,
            'Te devolveremos tu equipo sin reparar.'.($conCargo ? '' : ' Este servicio no tiene cargos para ti.'), true);
    }

    /* -------------------------------- Apoyos -------------------------------- */

    public function evento(OrdenServicio $orden, ?User $quien, string $tipo, ?string $de, ?string $a, string $texto, bool $publico = false, array $datos = []): OrdenServicioEvento
    {
        return $orden->eventos()->create([
            'user_id' => $quien?->id,
            'tipo' => $tipo,
            'de_estado' => $de,
            'a_estado' => $a,
            'descripcion' => $texto,
            'publico' => $publico,
            'datos' => $datos ?: null,
            'created_at' => now(),
        ]);
    }

    public function exigirIngeniero(OrdenServicio $orden, User $quien): void
    {
        $this->exigir((int) $orden->ingeniero_id === (int) $quien->id || $quien->isAdmin(),
            'Solo el ingeniero asignado puede hacer el diagnóstico de esta orden.');
    }

    public function exigir(bool $ok, string $mensaje, string $campo = 'orden'): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$campo => $mensaje]);
        }
    }

    /** A quién se le avisa en el cliente: el contacto (si recibe avisos) o el correo del cliente. */
    public function correoCliente(OrdenServicio $orden): ?string
    {
        $c = $orden->contacto;
        if ($c && $c->recibe_avisos && filled($c->correo)) {
            return $c->correo;
        }

        return filled($orden->customer?->gmail) ? $orden->customer->gmail : null;
    }

    public function avisarCliente(OrdenServicio $orden, string $tipo): void
    {
        $correo = $this->correoCliente($orden);
        if (! $correo || ! \App\Services\Agenda\Avisos::hayCorreo()) {
            return;
        }

        try {
            Notification::route('mail', $correo)->notifyNow(new OrdenServicioCliente($orden->fresh(['equipo', 'contacto', 'customer']), $tipo));
        } catch (Throwable $e) {
            Log::warning('Aviso al cliente de '.$orden->folio.' no salió: '.$e->getMessage());
        }
    }

    /**
     * Aviso a todo el grupo que tiene el permiso marcado (menos a quien hizo
     * la acción). Solo para lo que todavía no tiene dueño: equipo por
     * asignar o validación pendiente.
     */
    public function avisarEquipo(OrdenServicio $orden, string $permiso, string $titulo, string $texto, ?User $menos = null): void
    {
        Destinatarios::conPermiso($permiso)
            ->reject(fn (User $u) => $u->id === $menos?->id)
            ->each(fn (User $u) => $this->notificar($u, new OrdenServicioAviso($orden, $titulo, $texto)));
    }

    /**
     * Aviso solo a quien lleva la orden: por omisión, quien la asignó. Si ya
     * no está activo o ya no tiene el permiso, al grupo que sí lo tiene.
     * Con $ingeniero también al ingeniero asignado, sin repetirle el aviso.
     */
    public function avisarEncargado(OrdenServicio $orden, string $permiso, string $titulo, string $texto, ?User $menos = null, bool $ingeniero = false, ?int $encargadoId = null): void
    {
        $encargado = User::find($encargadoId ?? $orden->asignaciones()->value('asignada_por'));
        $destino = $encargado?->isApproved() && $encargado->can($permiso)
            ? collect([$encargado])
            : Destinatarios::conPermiso($permiso);

        if ($ingeniero && $orden->ingeniero) {
            $destino = $destino->concat([$orden->ingeniero]);
        }

        $destino->unique('id')
            ->reject(fn (User $u) => $u->id === $menos?->id)
            ->each(fn (User $u) => $this->notificar($u, new OrdenServicioAviso($orden, $titulo, $texto)));
    }

    public function notificar(User $u, $notificacion): void
    {
        try {
            $u->notifyNow($notificacion);
        } catch (Throwable $e) {
            Log::warning('Aviso de servicio técnico no salió a '.$u->name.': '.$e->getMessage());
        }
    }
}

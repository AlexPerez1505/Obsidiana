<?php

namespace App\Support;

/**
 * Todo lo que se puede permitir o negar en el sistema.
 *
 * El catálogo vive en código, no en la base, porque un permiso solo
 * significa algo si hay código que lo revisa. Guardarlos sueltos en una
 * tabla llevaba a permisos huérfanos que nadie consultaba y a llaves mal
 * escritas que jamás se cumplían.
 *
 * Lo que sí vive en la base es la asignación: qué rol tiene cuál permiso.
 * Se sincroniza con `php artisan permisos:sincronizar`.
 *
 * El administrador no aparece aquí: siempre puede todo, y eso se resuelve
 * antes de consultar permisos (ver AppServiceProvider).
 */
class CatalogoPermisos
{
    /**
     * Permisos agrupados por módulo, como se ven en la pantalla de roles.
     *
     * @return array<string, array{titulo: string, descripcion: string, permisos: array<string, string>}>
     */
    public static function grupos(): array
    {
        return [
            'clientes' => [
                'titulo' => 'Clientes',
                'descripcion' => 'El directorio comercial.',
                'permisos' => [
                    'clientes.ver' => 'Ver clientes y su detalle',
                    // Sin este permiso el usuario solo ve los clientes que
                    // él mismo registró (los que tienen su nombre de asesor).
                    'clientes.ver_todos' => 'Ver los clientes de todos los asesores',
                    'clientes.crear' => 'Registrar clientes nuevos',
                    'clientes.editar' => 'Editar datos de un cliente',
                    'clientes.eliminar' => 'Eliminar clientes',
                    // Borra al cliente con TODO su historial (ventas,
                    // cotizaciones, pagos, servicios, garantías). Solo se
                    // presta para limpiar registros de prueba.
                    'clientes.eliminar_definitivo' => 'Eliminar clientes con todo su historial',
                    // Carga masiva desde Excel. No se le da a ningún rol de
                    // arranque: por omisión solo los administradores importan.
                    'clientes.importar' => 'Importar clientes desde Excel',
                ],
            ],

            'cotizaciones' => [
                'titulo' => 'Cotizaciones',
                'descripcion' => 'Propuestas antes de cerrar la venta.',
                'permisos' => [
                    'cotizaciones.ver' => 'Ver cotizaciones',
                    // Sin este permiso solo ve las cotizaciones que él mismo hizo.
                    'cotizaciones.ver_todas' => 'Ver las cotizaciones de todos los asesores',
                    'cotizaciones.crear' => 'Crear cotizaciones',
                    'cotizaciones.editar' => 'Editar cotizaciones',
                    'cotizaciones.eliminar' => 'Eliminar cotizaciones',
                ],
            ],

            'ventas' => [
                'titulo' => 'Ventas',
                'descripcion' => 'Cierre de venta, contratos y garantías.',
                'permisos' => [
                    'ventas.ver' => 'Ver ventas',
                    // Sin este permiso solo ve sus propias ventas, también
                    // en Cobranza y en las tarjetas del tablero.
                    'ventas.ver_todas' => 'Ver las ventas y la cobranza de todos los asesores',
                    'ventas.crear' => 'Registrar ventas',
                    'ventas.editar' => 'Editar ventas ya registradas',
                    'ventas.eliminar' => 'Eliminar ventas',
                ],
            ],

            'tienda' => [
                'titulo' => 'Tienda en línea',
                'descripcion' => 'Solicitudes de cotización que llegan desde la página web.',
                'permisos' => [
                    'tienda.ver' => 'Ver las solicitudes de la tienda en línea',
                    'tienda.atender' => 'Cambiar el estado de las solicitudes y anotar seguimiento',
                ],
            ],

            'cobranza' => [
                'titulo' => 'Cobranza',
                'descripcion' => 'Lo que deben y los pagos que entran.',
                'permisos' => [
                    'cobranza.ver' => 'Ver saldos y quién debe',
                    'cobranza.registrar' => 'Registrar pagos y emitir recibos (además necesita NIP o ser administrador)',
                    'cobranza.comprobantes' => 'Subir comprobantes de pago y efectivo de sus ventas (quedan por aprobar)',
                    'cobranza.ajustar' => 'Mover fechas y montos del plan de pagos',
                    'cobranza.eliminar' => 'Eliminar cobros y parcialidades',
                ],
            ],

            'facturacion' => [
                'titulo' => 'Facturación',
                'descripcion' => 'Borradores de factura.',
                'permisos' => [
                    'facturacion.ver' => 'Ver facturas',
                    'facturacion.crear' => 'Crear borradores de factura',
                    'facturacion.eliminar' => 'Eliminar borradores de factura',
                ],
            ],

            'inventario' => [
                'titulo' => 'Inventario',
                'descripcion' => 'Lo que entra, lo que hay y lo que se identifica.',
                'permisos' => [
                    'inventario.ver' => 'Ver inventario, productos y equipos',
                    'inventario.registrar' => 'Registrar entradas de equipo',
                    'inventario.editar' => 'Editar productos y equipos',
                    'inventario.eliminar' => 'Eliminar entradas y productos',
                    'inventario.escanear' => 'Escanear etiquetas desde la app (API)',
                    'inventario.consulta_escaneo' => 'Consulta por escaneo (existencias e historial de una etiqueta)',
                    'inventario.catalogo' => 'Administrar el catálogo (tipos, marcas, modelos)',
                    'inventario.catalogo_eliminar' => 'Eliminar categorías, tipos, subtipos, marcas y modelos',
                ],
            ],

            'salidas' => [
                'titulo' => 'Órdenes de salida',
                'descripcion' => 'Preparar, emplayar y firmar lo que sale por una venta.',
                'permisos' => [
                    'salidas.ver' => 'Ver las órdenes de salida',
                    'salidas.preparar' => 'Marcar preparado / emplayado y firmar la salida',
                    'salidas.asignar' => 'Asignar quién prepara el equipo vendido',
                    'salidas.eliminar' => 'Eliminar evidencias de las órdenes de salida',
                ],
            ],

            'rutas' => [
                'titulo' => 'Logística y rutas',
                'descripcion' => 'Rutas de reparto, rastreo del vehículo y evidencias de entrega.',
                'permisos' => [
                    'rutas.ver' => 'Ver las rutas y su historial',
                    'rutas.crear' => 'Crear rutas y optimizar el orden de las paradas',
                    'rutas.editar' => 'Editar rutas antes de salir y reoptimizar en curso',
                    'rutas.operar' => 'Iniciar, finalizar o cancelar rutas',
                    'rutas.mapa' => 'Ver el mapa en vivo de la flota',
                    'rutas.eliminar' => 'Eliminar rutas',
                    'rutas.incidencias' => 'Ver y resolver las incidencias reportadas en ruta',
                    'rutas.flota' => 'Gestionar combustible, kilometraje y mantenimiento de los vehículos',
                    'rutas.flota_eliminar' => 'Eliminar registros de combustible y mantenimiento de la flota',
                    'rutas.analytics' => 'Ver los indicadores de logística',
                    // Quien lo tiene recibe rutas y reporta su GPS y entregas
                    'rutas.chofer' => 'Ser chofer: ver sus rutas, reportar GPS y cerrar entregas',
                ],
            ],

            'asistencia' => [
                'titulo' => 'Asistencia (RH)',
                'descripcion' => 'Checador con huella, horarios, incidencias del día y prenómina.',
                'permisos' => [
                    'asistencia.ver' => 'Ver el panel de asistencia, las checadas y los indicadores',
                    'asistencia.gestionar' => 'Horarios, festivos, incidencias del día, checadas manuales y anulaciones',
                    'asistencia.biometria' => 'Administrar lectores y registrar huellas',
                    'asistencia.eliminar' => 'Eliminar eventos, festivos e incidencias de asistencia',
                    'asistencia.biometria_eliminar' => 'Eliminar huellas registradas',
                    'asistencia.nomina_eliminar' => 'Eliminar conceptos y reglas de nómina',
                    // Aparte: incluye sueldos
                    'asistencia.nomina' => 'Ver la prenómina y editar sueldos',
                ],
            ],

            'comisiones' => [
                'titulo' => 'Comisiones',
                'descripcion' => 'Quién vendió más y cuánto le toca.',
                'permisos' => [
                    'comisiones.ver' => 'Ver el ranking de asesores y sus comisiones',
                    'comisiones.gestionar' => 'Definir porcentajes y registrar pagos de comisión',
                    'comisiones.eliminar' => 'Eliminar pagos de comisión',
                ],
            ],

            'procesos' => [
                'titulo' => 'Procesos',
                'descripcion' => 'Ingeniería, hojalatería y limpieza.',
                'permisos' => [
                    'procesos.ver' => 'Ver las colas de trabajo',
                    // Sin este permiso solo ve los procesos que tiene asignados.
                    // Es solo para ver: trabajarlos sigue siendo de su responsable.
                    'procesos.ver_todos' => 'Ver todos los procesos, aunque no los tenga asignados (solo consulta)',
                    'procesos.trabajar' => 'Tomar piezas y cerrar procesos',
                    'procesos.descartar' => 'Descartar un proceso que no hacía falta',
                ],
            ],

            'precios' => [
                'titulo' => 'Precios',
                'descripcion' => 'Aparte del resto: no todos deben ver cuánto cuesta.',
                'permisos' => [
                    'precios.ver' => 'Ver los precios de venta en Inventario',
                    'precios.editar' => 'Definir y cambiar precios de venta',
                ],
            ],

            'marketing' => [
                'titulo' => 'Marketing',
                'descripcion' => 'Guía de marca, calendario y flyers.',
                'permisos' => [
                    'marketing.ver' => 'Entrar a Marketing',
                    'marketing.editar' => 'Editar contenido de Marketing',
                    'marketing.aprobar' => 'Aprobar flyers',
                    'marketing.eliminar' => 'Eliminar tareas y eventos de Marketing',
                ],
            ],

            'promociones' => [
                'titulo' => 'Marketing y promociones',
                'descripcion' => 'Campañas por WhatsApp, cupones de descuento y sus resultados.',
                'permisos' => [
                    'promociones.ver' => 'Ver campañas, cupones y resultados',
                    'promociones.gestionar' => 'Crear, editar, duplicar y cancelar campañas',
                    'promociones.enviar' => 'Mandar pruebas, programar, enviar y pausar campañas',
                    'cupones.gestionar' => 'Crear, editar y pausar cupones',
                    'promociones.consentimiento' => 'Registrar o quitar el consentimiento de un cliente',
                ],
            ],

            'mensajeria' => [
                'titulo' => 'Mensajería',
                'descripcion' => 'Conversaciones de WhatsApp con clientes.',
                'permisos' => [
                    'mensajeria.ver' => 'Ver las conversaciones de WhatsApp',
                    'mensajeria.responder' => 'Contestar, mandar archivos y plantillas por WhatsApp',
                    'mensajeria.eliminar' => 'Eliminar conversaciones de WhatsApp (solo de Obsidiana)',
                ],
            ],

            'servicios' => [
                'titulo' => 'Servicios',
                'descripcion' => 'Órdenes de servicio y técnicos.',
                'permisos' => [
                    'servicios.ver' => 'Ver historial de servicios',
                    'servicios.crear' => 'Crear órdenes de servicio',
                    'servicios.eliminar' => 'Eliminar órdenes de servicio, cartas de garantía y refacciones',
                ],
            ],

            'servicio_tecnico' => [
                'titulo' => 'Servicio técnico',
                'descripcion' => 'Órdenes ST: recepción de equipos de clientes, asignación, diagnóstico y seguimiento.',
                'permisos' => [
                    // Sin "ver todas" solo ve las que le asignaron o las que él recibió.
                    'st.ver' => 'Ver órdenes de servicio técnico',
                    'st.ver_todas' => 'Ver todas las órdenes (no solo las suyas)',
                    'st.recibir' => 'Recibir equipos y abrir órdenes',
                    'st.asignar' => 'Asignar y reasignar órdenes a ingenieros (coordinación)',
                    'st.diagnosticar' => 'Diagnosticar y reparar (aparece en la lista de ingenieros)',
                    'st.presupuestar' => 'Armar y enviar presupuestos de servicio',
                    'st.registrar_decision' => 'Registrar la decisión del cliente cuando autoriza por otro canal',
                    // Nunca sobre su propia reparación (lo revisa el sistema).
                    'st.validar' => 'Validación técnica (pruebas de salida) y criterios de aceptación',
                    'st.ver_costos' => 'Ver costos internos de los presupuestos de servicio',
                    'st.vender' => 'Generar la venta de la orden (o cerrarla sin cargos)',
                    'st.devolver' => 'Entregar o enviar el equipo al cliente',
                    // Sin crédito pactado, entregar con saldo pendiente es una excepción.
                    'st.entregar_con_saldo' => 'Autorizar entregar con saldo pendiente sin crédito',
                    'st.cancelar' => 'Cancelar órdenes',
                ],
            ],

            'garantias' => [
                'titulo' => 'Garantías',
                'descripcion' => 'Pólizas por equipo, reclamaciones, costos y recuperaciones.',
                'permisos' => [
                    'garantias.ver' => 'Ver garantías, reclamaciones e indicadores',
                    'garantias.gestionar' => 'Registrar y atender reclamaciones, gastos y préstamos',
                    'garantias.dictaminar' => 'Dictaminar si una garantía procede o no',
                    // Excepciones: aceptar garantías vencidas, aprobar gastos
                    // arriba del límite, corregir fechas y anular pólizas.
                    'garantias.aprobar' => 'Autorizar excepciones, gastos grandes, cambios de fechas y anulaciones',
                    'garantias.configurar' => 'Configurar coberturas y regenerar garantías desde las ventas',
                ],
            ],

            'agenda' => [
                'titulo' => 'Agenda',
                'descripcion' => 'Mi agenda, seguimientos de clientes y eventos de la empresa.',
                'permisos' => [
                    'agenda.ver' => 'Usar la agenda (sus actividades, seguimientos y los eventos que le tocan)',
                    'agenda.ver_todos' => 'Consultar la agenda de cualquier usuario (lo privado sale como "Ocupado")',
                    'agenda.reasignar' => 'Asignar y reasignar actividades y seguimientos a otras personas de su equipo',
                    'agenda.empresa' => 'Publicar y modificar eventos para la empresa, departamentos o equipos',
                    'agenda.equipos' => 'Administrar los equipos de trabajo de la agenda',
                    'agenda.carga' => 'Ver la carga de trabajo por responsable',
                ],
            ],

            'administracion' => [
                'titulo' => 'Administración',
                'descripcion' => 'Quién entra al sistema y qué puede hacer.',
                'permisos' => [
                    'usuarios.ver' => 'Ver el panel de usuarios',
                    'usuarios.aprobar' => 'Aprobar o rechazar cuentas nuevas',
                    'usuarios.editar' => 'Editar usuarios y asignarles roles',
                    'usuarios.eliminar' => 'Eliminar cuentas que no tienen historial (de prueba o que nunca se usaron)',
                    'roles.gestionar' => 'Crear roles y definir qué puede cada uno',
                    'roles.eliminar' => 'Eliminar roles sin usuarios asignados',
                    'agenda.eliminar' => 'Eliminar eventos de la agenda administrativa',
                    'viaticos.ver' => 'Consultar viáticos, viajes y sus gastos',
                    'viaticos.ver_todos' => 'Consultar los viáticos y viajes de todos los usuarios',
                    'viaticos.crear' => 'Registrar nuevos viáticos y viajes',
                    'viaticos.editar' => 'Editar viáticos, viajes y sus gastos',
                    'viaticos.eliminar' => 'Eliminar viáticos y gastos de viajes',
                    'paqueteria.ver' => 'Consultar envíos y guías de paquetería',
                    'paqueteria.crear' => 'Registrar nuevos envíos de paquetería',
                    'paqueteria.editar' => 'Editar envíos de paquetería',
                    'paqueteria.eliminar' => 'Eliminar envíos y administrar guías de paquetería',
                    'entregas_guias.ver' => 'Consultar entregas de guías y sus equipos vinculados',
                    'entregas_guias.crear' => 'Registrar entregas de guías con firma y evidencia',
                    'entregas_guias.editar' => 'Corregir entregas de guías ya registradas',
                    'entregas_guias.eliminar' => 'Eliminar entregas de guías',
                    'congresos.ver' => 'Ver congresos',
                    'congresos.editar' => 'Crear y editar congresos',
                    'congresos.eliminar' => 'Eliminar congresos y retirar unidades o participantes',
                    'actividad.ver' => 'Ver la línea de tiempo de actividad de todos los usuarios',
                ],
            ],

            'api' => [
                'titulo' => 'API e integraciones',
                'descripcion' => 'Llaves para que otros sistemas se conecten a Obsidiana.',
                'permisos' => [
                    // Una llave nunca puede más que su dueño; sin ser admin
                    // solo se emiten llaves a nombre propio.
                    'api.llaves' => 'Crear y revocar llaves de integración de la API',
                ],
            ],
        ];
    }

    /** Todas las llaves, aplanadas. */
    public static function llaves(): array
    {
        return collect(static::grupos())
            ->flatMap(fn (array $g) => array_keys($g['permisos']))
            ->all();
    }

    /** El texto de un permiso, para mostrarlo en pantalla. */
    public static function etiqueta(string $llave): string
    {
        foreach (static::grupos() as $grupo) {
            if (isset($grupo['permisos'][$llave])) {
                return $grupo['permisos'][$llave];
            }
        }

        return $llave;
    }

    /** ¿Existe este permiso? Evita guardar llaves inventadas. */
    public static function existe(string $llave): bool
    {
        return in_array($llave, static::llaves(), true);
    }
}

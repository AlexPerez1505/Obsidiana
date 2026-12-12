<?php

return [
    /*
    | Plantillas de WhatsApp (Meta) para los avisos del servicio técnico.
    | Mientras no estén aprobadas se dejan vacías: el aviso sale por la
    | campana y el correo. Al aprobarse, se pone su nombre en el .env.
    */
    'whatsapp' => [
        // Al ingeniero: {{1}} nombre, {{2}} quien asignó, {{3}} folio y equipo. Botón con la liga.
        'asignada' => env('ST_WA_ASIGNADA', 'orden_servicio_asignada'),
    ],
];

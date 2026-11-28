@include('structure.commercial_management._documento_pdf', [
    'doc' => $venta,
    'titulo' => $tituloPdf ?? 'Venta',
    'leyenda' => $leyendaPdf ?? 'Grupo MediBuy · Comprobante de venta · Precios en MXN.',
    'mostrarPrecios' => $mostrarPrecios ?? true,
    'mostrarTotal' => $mostrarTotal ?? ($mostrarPrecios ?? true),
    'urlPublica' => array_key_exists('urlPublicaPdf', get_defined_vars())
        ? $urlPublicaPdf
        : ($venta->public_token
        ? route('publico.venta', $venta->public_token)
        : null),
])

<?php
declare(strict_types=1);
require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    $entrada = leer_json();
    $filtros = validar_filtros(
        $entrada['modo'] ?? null,
        $entrada['emociones'] ?? null,
        $entrada['temas'] ?? []
    );
    $total = $entrada['total_sorteo'] ?? null;
    if (!is_int($total) || $total < 9 || $total > 15) {
        throw new ErrorApi(422, 'invalid_draw_size', 'El sorteo debe tener entre 9 y 15 canciones.');
    }
    responder_json(comprobar_disponibilidad(catalogo_activo(), $filtros, $total));
});

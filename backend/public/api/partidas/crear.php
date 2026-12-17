<?php
declare(strict_types=1);
require __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    $usuario = exigir_usuario();
    responder_json(crear_partida(db(), $usuario['id'], leer_json()), 201);
});

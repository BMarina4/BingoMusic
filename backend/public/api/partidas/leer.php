<?php
declare(strict_types=1);
require __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $usuario = exigir_usuario();
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id || $id < 1) {
        throw new ErrorApi(400, 'invalid_game_id', 'El identificador de partida no es válido.');
    }
    $partida = buscar_partida(db(), $id, $usuario['id']);
    responder_json(leer_estado_partida(db(), $partida));
});

<?php
declare(strict_types=1);
require __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    $usuario = exigir_usuario();
    $entrada = leer_json();
    $id = $entrada['id'] ?? null;
    $version = $entrada['version'] ?? null;
    if (!is_int($id) || $id < 1 || !is_int($version) || $version < 1) {
        throw new ErrorApi(422, 'invalid_game_state', 'La partida o su versión no son válidas.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $partida = buscar_partida($pdo, $id, $usuario['id'], true);
        if ((int) $partida['version'] !== $version) {
            throw new ErrorApi(409, 'stale_version', 'La partida cambió en otra ventana. Se actualizará.');
        }
        if ($partida['estado'] !== 'active') {
            throw new ErrorApi(422, 'game_finished', 'Esta partida ya no está activa.');
        }
        if ((int) $partida['ronda'] >= (int) $partida['total_sorteo']) {
            throw new ErrorApi(422, 'draw_finished', 'Ya han salido todas las canciones.');
        }

        $ronda = (int) $partida['ronda'] + 1;
        $estado = $ronda === (int) $partida['total_sorteo'] ? 'finished' : 'active';
        $actualizar = $pdo->prepare(
            'UPDATE partidas SET ronda = :ronda, estado = :estado, version = version + 1
             WHERE id = :id AND usuario_id = :usuario AND version = :version'
        );
        $actualizar->execute([
            'ronda' => $ronda,
            'estado' => $estado,
            'id' => $id,
            'usuario' => $usuario['id'],
            'version' => $version,
        ]);
        if ($actualizar->rowCount() !== 1) {
            throw new ErrorApi(409, 'stale_version', 'La partida cambió en otra ventana. Se actualizará.');
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    $actualizada = buscar_partida($pdo, $id, $usuario['id']);
    responder_json(leer_estado_partida($pdo, $actualizada));
});

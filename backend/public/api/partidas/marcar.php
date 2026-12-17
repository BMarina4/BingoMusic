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
    $posicion = $entrada['posicion'] ?? null;
    if (
        !is_int($id) || $id < 1
        || !is_int($version) || $version < 1
        || !is_int($posicion) || $posicion < 0 || $posicion > 8
    ) {
        throw new ErrorApi(422, 'invalid_mark', 'Los datos de la marca no son válidos.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $partida = buscar_partida($pdo, $id, $usuario['id'], true);
        if ((int) $partida['version'] !== $version) {
            throw new ErrorApi(409, 'stale_version', 'La partida cambió en otra ventana. Se actualizará.');
        }
        if (!in_array($partida['estado'], ['active', 'finished'], true)) {
            throw new ErrorApi(422, 'game_finished', 'No se puede marcar una partida finalizada.');
        }

        $buscarCancion = $pdo->prepare(
            'SELECT id, posicion_sorteo, marcada FROM partida_canciones
             WHERE partida_id = :partida AND posicion_carton = :posicion'
        );
        $buscarCancion->execute(['partida' => $id, 'posicion' => $posicion]);
        $cancion = $buscarCancion->fetch();
        if (!$cancion) {
            throw new ErrorApi(422, 'invalid_mark', 'Esa casilla no pertenece al cartón.');
        }
        if ((int) $cancion['posicion_sorteo'] > (int) $partida['ronda']) {
            throw new ErrorApi(422, 'not_drawn_yet', 'Esa canción todavía no ha salido.');
        }
        if ((bool) $cancion['marcada']) {
            throw new ErrorApi(422, 'already_marked', 'Esa casilla ya está marcada.');
        }

        $pdo->prepare(
            'UPDATE partida_canciones SET marcada = TRUE WHERE id = :id'
        )->execute(['id' => $cancion['id']]);
        $obtenerMarcas = $pdo->prepare(
            'SELECT posicion_carton FROM partida_canciones
             WHERE partida_id = :partida AND marcada = TRUE'
        );
        $obtenerMarcas->execute(['partida' => $id]);
        $marcadas = array_map('intval', $obtenerMarcas->fetchAll(PDO::FETCH_COLUMN));
        $linea = tiene_linea_horizontal($marcadas);
        $bingo = tiene_bingo($marcadas);
        $actualizar = $pdo->prepare(
            'UPDATE partidas
             SET linea = :linea, estado = :estado, version = version + 1
             WHERE id = :id AND usuario_id = :usuario AND version = :version'
        );
        $actualizar->execute([
            'linea' => $linea ? 1 : 0,
            'estado' => $bingo ? 'won' : $partida['estado'],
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

<?php
declare(strict_types=1);

function buscar_partida(PDO $pdo, int $partidaId, int $usuarioId, bool $bloquear = false): array
{
    $sql = 'SELECT * FROM partidas WHERE id = :id AND usuario_id = :usuario';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $consulta = $pdo->prepare($sql);
    $consulta->execute(['id' => $partidaId, 'usuario' => $usuarioId]);
    $partida = $consulta->fetch();
    if (!$partida) {
        throw new ErrorApi(404, 'game_not_found', 'No se encontró esa partida.');
    }

    return $partida;
}

function leer_estado_partida(PDO $pdo, array $partida): array
{
    $consulta = $pdo->prepare(
        'SELECT origen_id, title, artist, audio_path, theme_slug, emotion_slug,
                posicion_sorteo, posicion_carton, marcada
         FROM partida_canciones WHERE partida_id = :id ORDER BY posicion_sorteo'
    );
    $consulta->execute(['id' => $partida['id']]);
    $sorteo = [];
    $carton = array_fill(0, 9, null);
    $marcadas = [];
    foreach ($consulta->fetchAll() as $fila) {
        if (!is_string($fila['audio_path']) || trim($fila['audio_path']) === '') {
            throw new ErrorApi(
                410,
                'legacy_game_without_audio',
                'Esta partida contiene canciones de prueba sin audio. Inicia una partida nueva.'
            );
        }
        $cancion = [
            'id' => (int) $fila['origen_id'],
            'title' => $fila['title'],
            'artist' => $fila['artist'],
            'audio_path' => $fila['audio_path'],
            'theme_slug' => $fila['theme_slug'],
            'emotion_slug' => $fila['emotion_slug'],
            'posicion_sorteo' => (int) $fila['posicion_sorteo'],
            'posicion_carton' => $fila['posicion_carton'] === null
                ? null
                : (int) $fila['posicion_carton'],
            'marcada' => (bool) $fila['marcada'],
            'ya_salio' => (int) $fila['posicion_sorteo'] <= (int) $partida['ronda'],
        ];
        $sorteo[] = $cancion;
        if ($cancion['posicion_carton'] !== null) {
            $carton[$cancion['posicion_carton']] = $cancion;
            if ($cancion['marcada']) {
                $marcadas[] = $cancion['posicion_carton'];
            }
        }
    }

    return [
        'id' => (int) $partida['id'],
        'modo' => $partida['modo'],
        'emociones' => json_decode($partida['emociones_json'], true),
        'temas' => json_decode($partida['temas_json'], true),
        'ronda' => (int) $partida['ronda'],
        'total_sorteo' => (int) $partida['total_sorteo'],
        'version' => (int) $partida['version'],
        'estado' => $partida['estado'],
        'linea' => (bool) $partida['linea'],
        'marcadas' => $marcadas,
        'sorteo' => $sorteo,
        'carton' => $carton,
        'cancion_actual' => $partida['ronda'] > 0
            ? ($sorteo[(int) $partida['ronda'] - 1] ?? null)
            : null,
    ];
}

function crear_partida(PDO $pdo, int $usuarioId, array $entrada): array
{
    $filtros = validar_filtros(
        $entrada['modo'] ?? null,
        $entrada['emociones'] ?? null,
        $entrada['temas'] ?? []
    );
    $tamano = $entrada['total_sorteo'] ?? null;
    if (!is_int($tamano) || $tamano < 9 || $tamano > 15) {
        throw new ErrorApi(422, 'invalid_draw_size', 'El sorteo debe tener entre 9 y 15 canciones.');
    }
    $requestId = $entrada['request_id'] ?? null;
    if (!is_string($requestId) || !preg_match(
        '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
        $requestId
    )) {
        throw new ErrorApi(422, 'invalid_request_id', 'La solicitud necesita un identificador válido.');
    }

    $existente = $pdo->prepare(
        'SELECT id FROM partidas WHERE usuario_id = :usuario AND request_id = :request'
    );
    $existente->execute(['usuario' => $usuarioId, 'request' => $requestId]);
    $idExistente = $existente->fetchColumn();
    if ($idExistente !== false) {
        return leer_estado_partida($pdo, buscar_partida($pdo, (int) $idExistente, $usuarioId));
    }

    $sorteo = crear_sorteo_y_carton(catalogo_activo(), $filtros, $tamano);
    $pdo->beginTransaction();
    try {
        $insertarPartida = $pdo->prepare(
            'INSERT INTO partidas
                (usuario_id, modo, emociones_json, temas_json, ronda, total_sorteo, version, estado, request_id)
             VALUES
                (:usuario, :modo, :emociones, :temas, 0, :total, 1, :estado, :request)'
        );
        $insertarPartida->execute([
            'usuario' => $usuarioId,
            'modo' => $filtros['modo'],
            'emociones' => json_encode($filtros['emociones'], JSON_THROW_ON_ERROR),
            'temas' => json_encode($filtros['temas'], JSON_THROW_ON_ERROR),
            'total' => $tamano,
            'estado' => 'active',
            'request' => $requestId,
        ]);
        $partidaId = (int) $pdo->lastInsertId();
        $insertarCancion = $pdo->prepare(
            'INSERT INTO partida_canciones
                (partida_id, origen_id, title, artist, audio_path, theme_slug, emotion_slug,
                 posicion_sorteo, posicion_carton)
             VALUES
                (:partida, :origen, :title, :artist, :audio, :tema, :emocion,
                 :sorteo, :carton)'
        );
        foreach ($sorteo['sorteo'] as $cancion) {
            $insertarCancion->execute([
                'partida' => $partidaId,
                'origen' => $cancion['id'],
                'title' => $cancion['title'],
                'artist' => $cancion['artist'],
                'audio' => $cancion['audio_path'],
                'tema' => $cancion['theme_slug'],
                'emocion' => $cancion['emotion_slug'],
                'sorteo' => $cancion['posicion_sorteo'],
                'carton' => $cancion['posicion_carton'],
            ]);
        }
        $pdo->commit();
    } catch (PDOException $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($error->getCode() === '23000') {
            $existente->execute(['usuario' => $usuarioId, 'request' => $requestId]);
            $idExistente = $existente->fetchColumn();
            if ($idExistente !== false) {
                return leer_estado_partida($pdo, buscar_partida($pdo, (int) $idExistente, $usuarioId));
            }
        }
        throw $error;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return leer_estado_partida($pdo, buscar_partida($pdo, $partidaId, $usuarioId));
}

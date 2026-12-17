<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

function comprobar_partida(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function pedir_api_partidas(
    string $metodo,
    string $ruta,
    ?array $payload,
    ?string $csrf,
    string $cookieFile
): array {
    $cabeceras = ['Accept: application/json'];
    if ($csrf !== null) {
        $cabeceras[] = 'X-CSRF-Token: ' . $csrf;
    }
    if ($payload !== null) {
        $cabeceras[] = 'Content-Type: application/json';
    }

    $curl = curl_init('http://127.0.0.1' . $ruta);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_HTTPHEADER => $cabeceras,
    ]);
    if ($payload !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload, JSON_THROW_ON_ERROR));
    }

    $body = curl_exec($curl);
    if ($body === false) {
        $mensaje = curl_error($curl);
        throw new RuntimeException('No se pudo llamar a la API local: ' . $mensaje);
    }
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $json = json_decode($body, true);
    comprobar_partida(is_array($json), 'La API debe devolver JSON en ' . $ruta . '.');

    return ['status' => $status, 'json' => $json];
}

function esperar_partida(array $respuesta, int $status, bool $correcta): array
{
    comprobar_partida($respuesta['status'] === $status, 'Se esperaba HTTP ' . $status . '.');
    comprobar_partida(
        ($respuesta['json']['ok'] ?? null) === $correcta,
        'La respuesta debe cumplir el contrato JSON esperado.'
    );
    return $respuesta['json'][$correcta ? 'data' : 'error'];
}

$pdo = db();
$emails = [
    'hito8-a-' . bin2hex(random_bytes(6)) . '@example.invalid',
    'hito8-b-' . bin2hex(random_bytes(6)) . '@example.invalid',
];
$cookies = [
    tempnam(sys_get_temp_dir(), 'bingo-game-a-'),
    tempnam(sys_get_temp_dir(), 'bingo-game-b-'),
    tempnam(sys_get_temp_dir(), 'bingo-game-anon-'),
];
foreach ($cookies as $cookie) {
    if ($cookie === false) {
        throw new RuntimeException('No se pudo crear el almacén temporal de cookies.');
    }
}

try {
    $anonimo = esperar_partida(
        pedir_api_partidas('GET', '/api/partidas/listar.php', null, null, $cookies[2]),
        401,
        false
    );
    comprobar_partida($anonimo['code'] === 'unauthorized', 'El historial debe exigir una cuenta.');
    $sesionAnonima = esperar_partida(
        pedir_api_partidas('GET', '/api/session.php', null, null, $cookies[2]),
        200,
        true
    );
    $disponibilidad = esperar_partida(
        pedir_api_partidas('POST', '/api/disponibilidad.php', [
            'modo' => 'simple',
            'emociones' => ['calma'],
            'temas' => [],
            'total_sorteo' => 9,
        ], $sesionAnonima['csrf_token'], $cookies[2]),
        200,
        true
    );
    comprobar_partida(
        $disponibilidad['disponible'] && $disponibilidad['canciones_elegibles'] >= 9,
        'La disponibilidad debe contar el catálogo con el filtro y tamaño seleccionados.'
    );
    $filtroInvalido = esperar_partida(
        pedir_api_partidas('POST', '/api/disponibilidad.php', [
            'modo' => 'simple',
            'emociones' => ['feliz'],
            'temas' => [],
            'total_sorteo' => 9,
        ], $sesionAnonima['csrf_token'], $cookies[2]),
        422,
        false
    );
    comprobar_partida($filtroInvalido['code'] === 'invalid_emotions', 'La disponibilidad debe validar slugs.');

    $sesionA = esperar_partida(
        pedir_api_partidas('GET', '/api/session.php', null, null, $cookies[0]),
        200,
        true
    );
    $registroA = esperar_partida(
        pedir_api_partidas('POST', '/api/register.php', [
            'alias' => 'Partidas A',
            'email' => $emails[0],
            'password' => 'secreto',
        ], $sesionA['csrf_token'], $cookies[0]),
        201,
        true
    );
    $csrfA = $registroA['csrf_token'];

    $sesionB = esperar_partida(
        pedir_api_partidas('GET', '/api/session.php', null, null, $cookies[1]),
        200,
        true
    );
    esperar_partida(
        pedir_api_partidas('POST', '/api/register.php', [
            'alias' => 'Partidas B',
            'email' => $emails[1],
            'password' => 'secreto',
        ], $sesionB['csrf_token'], $cookies[1]),
        201,
        true
    );

    $entrada = [
        'modo' => 'simple',
        'emociones' => ['calma'],
        'temas' => [],
        'total_sorteo' => 9,
        'request_id' => '123e4567-e89b-42d3-a456-426614174000',
    ];
    $sinCsrf = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/crear.php', $entrada, null, $cookies[0]),
        403,
        false
    );
    comprobar_partida($sinCsrf['code'] === 'csrf_invalid', 'Crear una partida debe requerir CSRF.');

    $invalida = $entrada;
    $invalida['request_id'] = 'no-es-un-uuid';
    $errorUuid = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/crear.php', $invalida, $csrfA, $cookies[0]),
        422,
        false
    );
    comprobar_partida($errorUuid['code'] === 'invalid_request_id', 'La creación debe validar el identificador.');

    $creada = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/crear.php', $entrada, $csrfA, $cookies[0]),
        201,
        true
    );
    comprobar_partida(
        count($creada['carton']) === 9
        && count($creada['sorteo']) === 9
        && $creada['ronda'] === 0
        && $creada['estado'] === 'active',
        'La partida debe guardar cartón, sorteo y estado inicial.'
    );

    $repetida = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/crear.php', $entrada, $csrfA, $cookies[0]),
        201,
        true
    );
    comprobar_partida($repetida['id'] === $creada['id'], 'La misma solicitud no debe duplicar partidas.');

    $ajena = esperar_partida(
        pedir_api_partidas(
            'GET',
            '/api/partidas/leer.php?id=' . $creada['id'],
            null,
            null,
            $cookies[1]
        ),
        404,
        false
    );
    comprobar_partida($ajena['code'] === 'game_not_found', 'No se debe exponer una partida de otra cuenta.');
    comprobar_partida(
        esperar_partida(
            pedir_api_partidas('GET', '/api/partidas/listar.php', null, null, $cookies[1]),
            200,
            true
        ) === [],
        'El historial debe estar separado por usuario.'
    );

    $posicionPendiente = null;
    foreach ($creada['carton'] as $posicion => $cancion) {
        if (!$cancion['ya_salio']) {
            $posicionPendiente = $posicion;
            break;
        }
    }
    $noSorteada = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/marcar.php', [
            'id' => $creada['id'],
            'version' => $creada['version'],
            'posicion' => $posicionPendiente,
        ], $csrfA, $cookies[0]),
        422,
        false
    );
    comprobar_partida($noSorteada['code'] === 'not_drawn_yet', 'No se debe marcar una canción antes del sorteo.');

    $partida = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/avanzar.php', [
            'id' => $creada['id'],
            'version' => $creada['version'],
        ], $csrfA, $cookies[0]),
        200,
        true
    );
    comprobar_partida($partida['ronda'] === 1 && $partida['version'] === 2, 'Avanzar debe sortear una canción.');
    $desfasada = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/avanzar.php', [
            'id' => $creada['id'],
            'version' => $creada['version'],
        ], $csrfA, $cookies[0]),
        409,
        false
    );
    comprobar_partida($desfasada['code'] === 'stale_version', 'Una versión antigua debe dar conflicto.');

    while ($partida['ronda'] < $partida['total_sorteo']) {
        $partida = esperar_partida(
            pedir_api_partidas('POST', '/api/partidas/avanzar.php', [
                'id' => $partida['id'],
                'version' => $partida['version'],
            ], $csrfA, $cookies[0]),
            200,
            true
        );
    }
    comprobar_partida($partida['estado'] === 'finished', 'Al terminar el sorteo la partida debe quedar finalizada.');

    foreach (range(0, 8) as $posicion) {
        $partida = esperar_partida(
            pedir_api_partidas('POST', '/api/partidas/marcar.php', [
                'id' => $partida['id'],
                'version' => $partida['version'],
                'posicion' => $posicion,
            ], $csrfA, $cookies[0]),
            200,
            true
        );
        if ($posicion === 2) {
            comprobar_partida($partida['linea'], 'Completar una fila debe detectar línea.');
        }
        if ($posicion === 0) {
            $repetida = esperar_partida(
                pedir_api_partidas('POST', '/api/partidas/marcar.php', [
                    'id' => $partida['id'],
                    'version' => $partida['version'],
                    'posicion' => $posicion,
                ], $csrfA, $cookies[0]),
                422,
                false
            );
            comprobar_partida($repetida['code'] === 'already_marked', 'Una casilla marcada no debe repetirse.');
        }
    }
    comprobar_partida(
        $partida['estado'] === 'won' && count($partida['marcadas']) === 9,
        'Marcar el cartón completo debe declarar bingo.'
    );

    $sorteoGanado = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/avanzar.php', [
            'id' => $partida['id'],
            'version' => $partida['version'],
        ], $csrfA, $cookies[0]),
        422,
        false
    );
    comprobar_partida($sorteoGanado['code'] === 'game_finished', 'Una partida ganada no debe avanzar.');

    $segunda = $entrada;
    $segunda['total_sorteo'] = 9;
    $segunda['request_id'] = '123e4567-e89b-42d3-a456-426614174001';
    $abandonable = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/crear.php', $segunda, $csrfA, $cookies[0]),
        201,
        true
    );
    $abandonada = esperar_partida(
        pedir_api_partidas('POST', '/api/partidas/abandonar.php', [
            'id' => $abandonable['id'],
            'version' => $abandonable['version'],
        ], $csrfA, $cookies[0]),
        200,
        true
    );
    comprobar_partida($abandonada['estado'] === 'abandoned', 'Abandonar debe actualizar el historial.');

    $historial = esperar_partida(
        pedir_api_partidas('GET', '/api/partidas/listar.php', null, null, $cookies[0]),
        200,
        true
    );
    comprobar_partida(
        count($historial) === 2
        && in_array('won', array_column($historial, 'estado'), true)
        && in_array('abandoned', array_column($historial, 'estado'), true),
        'El historial debe conservar partidas ganadas y abandonadas.'
    );

    echo "Partidas: creación, sorteo, marcas, propiedad, versiones e historial: OK\n";
} finally {
    $limpiar = $pdo->prepare('DELETE FROM usuarios WHERE email IN (:email_a, :email_b)');
    $limpiar->execute(['email_a' => $emails[0], 'email_b' => $emails[1]]);
    foreach ($cookies as $cookie) {
        if (is_string($cookie) && is_file($cookie)) {
            unlink($cookie);
        }
    }
}

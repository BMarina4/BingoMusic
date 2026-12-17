<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

function comprobar_cuenta(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function pedir_api(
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

    $respuestaCabeceras = [];
    $curl = curl_init('http://127.0.0.1' . $ruta);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_HTTPHEADER => $cabeceras,
        CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$respuestaCabeceras): int {
            $partes = explode(':', $line, 2);
            if (count($partes) === 2) {
                $respuestaCabeceras[strtolower(trim($partes[0]))][] = trim($partes[1]);
            }
            return strlen($line);
        },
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
    comprobar_cuenta(is_array($json), 'La API debe devolver JSON en ' . $ruta . '.');

    return ['status' => $status, 'json' => $json, 'headers' => $respuestaCabeceras];
}

function esperar_cuenta(array $respuesta, int $status, bool $correcta): array
{
    comprobar_cuenta($respuesta['status'] === $status, 'Se esperaba HTTP ' . $status . '.');
    comprobar_cuenta(
        ($respuesta['json']['ok'] ?? null) === $correcta,
        'La respuesta debe cumplir el contrato JSON esperado.'
    );
    return $respuesta['json'][$correcta ? 'data' : 'error'];
}

function id_cookie_sesion(array $respuesta): ?string
{
    foreach ($respuesta['headers']['set-cookie'] ?? [] as $cookie) {
        if (preg_match('/^BINGOSESSID=([^;]+)/', $cookie, $coincidencias) === 1) {
            return $coincidencias[1];
        }
    }
    return null;
}

$pdo = db();
$email = 'hito7-' . bin2hex(random_bytes(8)) . '@example.invalid';
$cookieFile = tempnam(sys_get_temp_dir(), 'bingo-session-');
if ($cookieFile === false) {
    throw new RuntimeException('No se pudo crear el almacén temporal de cookies.');
}

try {
    $sesionInicial = pedir_api('GET', '/api/session.php', null, null, $cookieFile);
    $datosIniciales = esperar_cuenta($sesionInicial, 200, true);
    comprobar_cuenta($datosIniciales['usuario'] === null, 'La primera sesión debe ser anónima.');
    $csrf = $datosIniciales['csrf_token'] ?? '';
    comprobar_cuenta(is_string($csrf) && strlen($csrf) === 64, 'La sesión debe entregar token CSRF.');
    $cookieInicial = id_cookie_sesion($sesionInicial);
    comprobar_cuenta($cookieInicial !== null, 'La cookie de sesión debe estar configurada.');
    $setCookie = implode('; ', $sesionInicial['headers']['set-cookie'] ?? []);
    comprobar_cuenta(
        stripos($setCookie, 'httponly') !== false && stripos($setCookie, 'samesite=lax') !== false,
        'La cookie debe ser HttpOnly y SameSite=Lax.'
    );

    $sinCsrf = pedir_api('POST', '/api/register.php', [
        'email' => $email,
        'alias' => 'Prueba',
        'password' => 'secreto',
    ], null, $cookieFile);
    $errorCsrf = esperar_cuenta($sinCsrf, 403, false);
    comprobar_cuenta($errorCsrf['code'] === 'csrf_invalid', 'El POST sin token debe rechazarse por CSRF.');

    $invalida = pedir_api('POST', '/api/register.php', [
        'email' => 'correo-invalido',
        'alias' => 'Prueba',
        'password' => 'secreto',
    ], $csrf, $cookieFile);
    $errorRegistro = esperar_cuenta($invalida, 422, false);
    comprobar_cuenta($errorRegistro['code'] === 'invalid_registration', 'Los datos inválidos deben dar 422.');

    $registro = pedir_api('POST', '/api/register.php', [
        'email' => $email,
        'alias' => 'Prueba',
        'password' => 'secreto',
    ], $csrf, $cookieFile);
    $datosRegistro = esperar_cuenta($registro, 201, true);
    comprobar_cuenta(
        !str_contains(json_encode($datosRegistro, JSON_THROW_ON_ERROR), 'secreto')
        && !array_key_exists('password_hash', $datosRegistro['usuario']),
        'La respuesta nunca debe exponer la contraseña ni su hash.'
    );
    comprobar_cuenta(
        $datosRegistro['csrf_token'] !== $csrf,
        'El token CSRF debe rotar al crear la sesión autenticada.'
    );
    $cookieRegistro = id_cookie_sesion($registro);
    comprobar_cuenta(
        $cookieRegistro !== null && $cookieRegistro !== $cookieInicial,
        'El identificador de sesión debe regenerarse al registrarse.'
    );

    $sesionAutenticada = pedir_api('GET', '/api/session.php', null, null, $cookieFile);
    $datosAutenticados = esperar_cuenta($sesionAutenticada, 200, true);
    comprobar_cuenta(
        ($datosAutenticados['usuario']['email'] ?? null) === $email,
        'La sesión debe conservar al usuario entre solicitudes.'
    );

    $logoutInvalido = pedir_api('POST', '/api/logout.php', [], str_repeat('0', 64), $cookieFile);
    esperar_cuenta($logoutInvalido, 403, false);

    $logout = pedir_api('POST', '/api/logout.php', [], $datosRegistro['csrf_token'], $cookieFile);
    esperar_cuenta($logout, 200, true);
    $sesionAnonima = esperar_cuenta(
        pedir_api('GET', '/api/session.php', null, null, $cookieFile),
        200,
        true
    );
    comprobar_cuenta($sesionAnonima['usuario'] === null, 'Cerrar sesión debe eliminar al usuario.');

    $loginIncorrecto = pedir_api('POST', '/api/login.php', [
        'email' => $email,
        'password' => 'incorrecta',
    ], $sesionAnonima['csrf_token'], $cookieFile);
    $errorCredenciales = esperar_cuenta($loginIncorrecto, 401, false);
    $loginDesconocido = pedir_api('POST', '/api/login.php', [
        'email' => 'nadie@example.invalid',
        'password' => 'incorrecta',
    ], $sesionAnonima['csrf_token'], $cookieFile);
    $errorUsuario = esperar_cuenta($loginDesconocido, 401, false);
    comprobar_cuenta(
        $errorCredenciales['message'] === $errorUsuario['message'],
        'El login debe mostrar el mismo error para email inexistente o clave incorrecta.'
    );

    $login = pedir_api('POST', '/api/login.php', [
        'email' => $email,
        'password' => 'secreto',
    ], $sesionAnonima['csrf_token'], $cookieFile);
    $datosLogin = esperar_cuenta($login, 200, true);
    comprobar_cuenta(
        $datosLogin['usuario']['email'] === $email
        && $datosLogin['csrf_token'] !== $sesionAnonima['csrf_token'],
        'El login debe validar la contraseña y rotar el token CSRF.'
    );

    $duplicada = pedir_api('POST', '/api/register.php', [
        'email' => $email,
        'alias' => 'Otra',
        'password' => 'secreto',
    ], $datosLogin['csrf_token'], $cookieFile);
    $errorDuplicada = esperar_cuenta($duplicada, 422, false);
    comprobar_cuenta($errorDuplicada['code'] === 'email_taken', 'El correo duplicado debe dar 422 específico.');

    esperar_cuenta(
        pedir_api('POST', '/api/logout.php', [], $datosLogin['csrf_token'], $cookieFile),
        200,
        true
    );
    echo "Cuentas: registro, login, sesión, CSRF y logout: OK\n";
} finally {
    $limpiar = $pdo->prepare('DELETE FROM usuarios WHERE email = :email');
    $limpiar->execute(['email' => $email]);
    if (is_file($cookieFile)) {
        unlink($cookieFile);
    }
}

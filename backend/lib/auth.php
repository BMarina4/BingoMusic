<?php
declare(strict_types=1);

function iniciar_sesion(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('BINGOSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function csrf_token(): string
{
    iniciar_sesion();
    return $_SESSION['csrf_token'];
}

function exigir_csrf(): void
{
    $enviado = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($enviado) || !hash_equals(csrf_token(), $enviado)) {
        throw new ErrorApi(403, 'csrf_invalid', 'La solicitud ha caducado. Recarga la página.');
    }
}

function usuario_sesion(): ?array
{
    iniciar_sesion();
    if (!isset($_SESSION['usuario_id'], $_SESSION['alias'], $_SESSION['email'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['usuario_id'],
        'alias' => (string) $_SESSION['alias'],
        'email' => (string) $_SESSION['email'],
    ];
}

function exigir_usuario(): array
{
    $usuario = usuario_sesion();
    if ($usuario === null) {
        throw new ErrorApi(401, 'unauthorized', 'Inicia sesión para continuar.');
    }

    return $usuario;
}

function iniciar_sesion_usuario(array $usuario): string
{
    iniciar_sesion();
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = (int) $usuario['id'];
    $_SESSION['alias'] = (string) $usuario['alias'];
    $_SESSION['email'] = (string) $usuario['email'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}

function cerrar_sesion_usuario(): void
{
    iniciar_sesion();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $parametros = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parametros['path'],
            'domain' => $parametros['domain'],
            'secure' => $parametros['secure'],
            'httponly' => $parametros['httponly'],
            'samesite' => $parametros['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(static function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    $entrada = leer_json();
    $email = $entrada['email'] ?? null;
    $contrasena = $entrada['password'] ?? null;

    if (
        !is_string($email)
        || strlen(trim($email)) > 254
        || !is_string($contrasena)
        || strlen($contrasena) > 72
    ) {
        throw new ErrorApi(422, 'invalid_credentials', 'Introduce correo y contraseña.');
    }

    $consulta = db()->prepare(
        'SELECT id, alias, email, password_hash
         FROM usuarios
         WHERE email = :email'
    );
    $consulta->execute(['email' => strtolower(trim($email))]);
    $fila = $consulta->fetch();
    if (!$fila || !password_verify($contrasena, $fila['password_hash'])) {
        throw new ErrorApi(401, 'invalid_login', 'Correo o contraseña incorrectos.');
    }

    $usuario = [
        'id' => (int) $fila['id'],
        'alias' => $fila['alias'],
        'email' => $fila['email'],
    ];
    responder_json([
        'usuario' => $usuario,
        'csrf_token' => iniciar_sesion_usuario($usuario),
    ]);
});

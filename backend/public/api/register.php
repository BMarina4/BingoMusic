<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(static function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    $entrada = leer_json();
    $email = $entrada['email'] ?? null;
    $alias = $entrada['alias'] ?? null;
    $contrasena = $entrada['password'] ?? null;

    if (
        !is_string($email)
        || strlen(trim($email)) > 254
        || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
        || !is_string($alias)
        || preg_match('/^.{1,30}$/us', trim($alias)) !== 1
        || !is_string($contrasena)
        || strlen($contrasena) < 1
        || strlen($contrasena) > 72
    ) {
        throw new ErrorApi(
            422,
            'invalid_registration',
            'Revisa el correo, el alias y la contraseña (1–72 bytes).'
        );
    }

    $email = strtolower(trim($email));
    $alias = trim($alias);
    try {
        $consulta = db()->prepare(
            'INSERT INTO usuarios (email, alias, password_hash)
             VALUES (:email, :alias, :hash)'
        );
        $consulta->execute([
            'email' => $email,
            'alias' => $alias,
            'hash' => password_hash($contrasena, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            throw new ErrorApi(422, 'email_taken', 'Ya existe una cuenta con ese correo.');
        }
        throw $error;
    }

    $usuario = [
        'id' => (int) db()->lastInsertId(),
        'alias' => $alias,
        'email' => $email,
    ];
    $token = iniciar_sesion_usuario($usuario);
    responder_json(['usuario' => $usuario, 'csrf_token' => $token], 201);
});

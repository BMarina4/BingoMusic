<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(static function (): void {
    exigir_metodo('GET');
    $usuario = usuario_sesion();
    if ($usuario !== null) {
        $consulta = db()->prepare('SELECT id, alias, email FROM usuarios WHERE id = :id');
        $consulta->execute(['id' => $usuario['id']]);
        $fila = $consulta->fetch();
        if ($fila) {
            $usuario = [
                'id' => (int) $fila['id'],
                'alias' => $fila['alias'],
                'email' => $fila['email'],
            ];
        } else {
            cerrar_sesion_usuario();
            iniciar_sesion();
            $usuario = null;
        }
    }

    responder_json(['usuario' => $usuario, 'csrf_token' => csrf_token()]);
});

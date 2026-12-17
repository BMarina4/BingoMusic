<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(static function (): void {
    exigir_metodo('POST');
    exigir_csrf();
    cerrar_sesion_usuario();
    responder_json(['cerrada' => true]);
});

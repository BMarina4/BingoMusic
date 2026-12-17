<?php
declare(strict_types=1);
require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $catalogo = array_map(static function (array $cancion): array {
        return [
            'id' => $cancion['id'],
            'title' => $cancion['title'],
            'theme_slug' => $cancion['theme_slug'],
            'emotion_slug' => $cancion['emotion_slug'],
        ];
    }, catalogo_activo());
    responder_json($catalogo);
});

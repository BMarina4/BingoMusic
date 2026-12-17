<?php
declare(strict_types=1);

require __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(static function (): void {
    exigir_metodo('POST');
    $entrada = leer_json();

    $emocion = $entrada['emotion'] ?? null;
    if (!es_emocion_valida($emocion)) {
        throw new ErrorApi(422, 'invalid_emotion', 'Emoción no permitida');
    }

    $temas = $entrada['themes'] ?? [];
    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(422, 'invalid_theme', 'Los temas deben ser una lista');
    }

    foreach ($temas as $tema) {
        if (!es_tema_valido($tema)) {
            throw new ErrorApi(422, 'invalid_theme', 'Tema no permitido');
        }
    }

    responder_json([
        'emotion' => $emocion,
        'themes' => array_values(array_unique($temas)),
    ]);
});

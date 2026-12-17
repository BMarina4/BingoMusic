<?php
declare(strict_types=1);
require __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $usuario = exigir_usuario();
    $consulta = db()->prepare(
        'SELECT id, modo, emociones_json, temas_json, ronda, total_sorteo,
                version, estado, linea, creado_en
         FROM partidas
         WHERE usuario_id = :usuario
           AND NOT EXISTS (
               SELECT 1 FROM partida_canciones
               WHERE partida_id = partidas.id AND (audio_path IS NULL OR audio_path = \'\')
           )
         ORDER BY creado_en DESC LIMIT 25'
    );
    $consulta->execute(['usuario' => $usuario['id']]);
    $partidas = array_map(static function (array $fila): array {
        return [
            'id' => (int) $fila['id'],
            'modo' => $fila['modo'],
            'emociones' => json_decode($fila['emociones_json'], true),
            'temas' => json_decode($fila['temas_json'], true),
            'ronda' => (int) $fila['ronda'],
            'total_sorteo' => (int) $fila['total_sorteo'],
            'version' => (int) $fila['version'],
            'estado' => $fila['estado'],
            'linea' => (bool) $fila['linea'],
            'creado_en' => $fila['creado_en'],
        ];
    }, $consulta->fetchAll());
    responder_json($partidas);
});

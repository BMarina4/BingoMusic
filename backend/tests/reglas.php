<?php
declare(strict_types=1);

require __DIR__ . '/../lib/http.php';
require __DIR__ . '/../lib/emociones.php';
require __DIR__ . '/../lib/juego.php';

function comprobar_regla(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function esperar_error_api(callable $accion, int $status, string $codigo): void
{
    try {
        $accion();
    } catch (ErrorApi $error) {
        comprobar_regla(
            $error->status === $status && $error->codigo === $codigo,
            "Se esperaba HTTP $status ($codigo)."
        );
        return;
    }

    throw new RuntimeException("Se esperaba HTTP $status ($codigo), pero se aceptó la entrada.");
}

$catalogo = [];
for ($id = 1; $id <= 20; $id++) {
    $catalogo[] = [
        'id' => $id,
        'title' => "Canción $id",
        'artist' => 'Grupo de prueba',
        'theme_slug' => $id % 2 === 0 ? 'pop' : 'clasicos',
        'emotion_slug' => $id <= 12 ? 'calma' : 'energia',
        'active' => true,
    ];
}
$catalogo[] = [
    'id' => 21,
    'title' => 'Canción inactiva',
    'artist' => 'Grupo de prueba',
    'theme_slug' => 'pop',
    'emotion_slug' => 'calma',
    'active' => false,
];

$simple = validar_filtros('simple', ['calma'], []);
$mix = validar_filtros('mix', ['calma', 'energia'], []);
comprobar_regla(count(filtrar_canciones($catalogo, ['pop', 'clasicos'], ['calma'])) === 12, 'Los filtros combinan temas y emoción y omiten inactivas.');
comprobar_regla(comprobar_disponibilidad($catalogo, $simple, 9)['disponible'], 'El modo simple debe admitir nueve canciones suficientes.');
comprobar_regla(!comprobar_disponibilidad($catalogo, validar_filtros('simple', ['calma'], ['pop']), 9)['disponible'], 'El modo simple debe rechazar una selección insuficiente.');
comprobar_regla(comprobar_disponibilidad($catalogo, $mix, 15)['disponible'], 'El mix debe admitir el reparto 5 + 4 y un sorteo de quince.');

$partidaSimple = crear_sorteo_y_carton($catalogo, $simple, 9);
comprobar_regla(count($partidaSimple['carton']) === 9, 'El cartón simple debe tener nueve canciones.');
comprobar_regla(count($partidaSimple['sorteo']) === 9, 'El sorteo simple debe tener nueve canciones.');
comprobar_regla(count(array_unique(array_column($partidaSimple['sorteo'], 'id'))) === 9, 'El sorteo simple no debe repetir canciones.');
comprobar_regla(
    array_column($partidaSimple['sorteo'], 'posicion_sorteo') === range(1, 9),
    'Las canciones sorteadas deben tener posiciones consecutivas.'
);

$partidaMix = crear_sorteo_y_carton($catalogo, $mix, 15);
$emocionesCarton = array_count_values(array_column($partidaMix['carton'], 'emotion_slug'));
comprobar_regla(count($partidaMix['carton']) === 9, 'El cartón mix debe tener nueve canciones.');
comprobar_regla($emocionesCarton['calma'] === 5 && $emocionesCarton['energia'] === 4, 'El cartón mix debe respetar el reparto 5 + 4.');
comprobar_regla(count($partidaMix['sorteo']) === 15, 'El sorteo mix debe contener quince canciones.');
comprobar_regla(count(array_unique(array_column($partidaMix['sorteo'], 'id'))) === 15, 'El sorteo mix no debe repetir canciones.');
comprobar_regla(
    count(array_filter($partidaMix['sorteo'], static fn (array $cancion): bool => $cancion['posicion_carton'] === null)) === 6,
    'Las seis canciones extra no pertenecen al cartón.'
);

comprobar_regla(tiene_linea_horizontal([0, 1, 2]), 'Tres casillas de una fila forman línea.');
comprobar_regla(!tiene_linea_horizontal([0, 3, 6]), 'Una columna no forma línea horizontal.');
comprobar_regla(tiene_bingo(range(0, 8)), 'Las nueve casillas forman bingo.');
comprobar_regla(!tiene_bingo([0, 1, 2]), 'Una línea no cuenta como bingo.');
comprobar_regla(!tiene_bingo([0, 1, 2, 3, 4, 5, 6, 7, 7]), 'Una casilla duplicada no cuenta como bingo.');

esperar_error_api(
    static fn (): array => validar_filtros('rapido', ['calma'], []),
    422,
    'invalid_mode'
);
esperar_error_api(
    static fn (): array => validar_filtros('simple', ['feliz'], []),
    422,
    'invalid_emotions'
);
esperar_error_api(
    static fn (): array => validar_filtros('mix', ['calma', 'calma'], []),
    422,
    'invalid_emotions'
);
esperar_error_api(
    static fn (): array => validar_filtros('simple', ['calma'], ['cine', 'cine']),
    422,
    'invalid_themes'
);
esperar_error_api(
    static fn (): array => crear_sorteo_y_carton($catalogo, $simple, 8),
    422,
    'invalid_draw_size'
);
esperar_error_api(
    static fn (): array => crear_sorteo_y_carton($catalogo, $simple, 15),
    422,
    'not_enough_draw_songs'
);

echo "Reglas: filtros, disponibilidad, sorteo, línea y bingo: OK\n";

<?php
declare(strict_types=1);

require __DIR__ . '/../lib/http.php';
require __DIR__ . '/../lib/emociones.php';
require __DIR__ . '/../lib/catalogo_local.php';
require __DIR__ . '/../lib/juego.php';

function comprobar(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$catalogoLocal = canciones_locales();
$catalogo = $catalogoLocal;
$cancionesCalma = filtrar_canciones($catalogoLocal, [], ['calma']);
$cancionesEnergia = filtrar_canciones($catalogoLocal, [], ['energia']);
comprobar(count($catalogoLocal) >= 60, 'El catálogo local debe cargar las canciones de public/audio.');
comprobar(count($cancionesCalma) >= 9, 'Debe haber canciones locales suficientes para la emoción inicial.');
comprobar(count($cancionesEnergia) >= 6, 'Debe haber canciones locales suficientes para el modo mix.');
comprobar(
    count(array_unique(array_column($catalogoLocal, 'audio_path'))) === count($catalogoLocal),
    'Cada canción local debe apuntar a un archivo distinto.'
);
foreach ($catalogoLocal as $cancionLocal) {
    $rutaLocal = directorio_audio_local() . DIRECTORY_SEPARATOR
        . basename(rawurldecode($cancionLocal['audio_path']));
    comprobar(is_file($rutaLocal), 'La ruta de audio local debe existir: ' . $cancionLocal['audio_path']);
}
$filtrosLocales = validar_filtros('simple', ['calma'], []);
comprobar(
    comprobar_disponibilidad($catalogoLocal, $filtrosLocales, 9)['disponible'],
    'El catálogo local debe permitir iniciar la partida inicial.'
);
$partidaLocalSimple = crear_sorteo_y_carton($catalogoLocal, $filtrosLocales, 9);
comprobar(
    count(array_unique(array_column($partidaLocalSimple['sorteo'], 'audio_path'))) === 9,
    'El sorteo local debe reproducir nueve archivos distintos.'
);
$filtrosLocalesMix = validar_filtros('mix', ['calma', 'energia'], []);
$partidaLocalMix = crear_sorteo_y_carton($catalogoLocal, $filtrosLocalesMix, 15);
$emocionesLocalesMix = array_count_values(array_column($partidaLocalMix['carton'], 'emotion_slug'));
comprobar(
    $emocionesLocalesMix['calma'] === 5 && $emocionesLocalesMix['energia'] === 4,
    'El modo mix local debe respetar la distribución 5 + 4.'
);
$simple = validar_filtros('simple', ['calma'], []);
$partidaSimple = crear_sorteo_y_carton($catalogo, $simple, 9);
comprobar(count($partidaSimple['carton']) === 9, 'El cartón simple debe tener nueve casillas.');
comprobar(count($partidaSimple['sorteo']) === 9, 'El sorteo de nueve debe tener nueve canciones.');
comprobar(
    count(array_unique(array_column($partidaSimple['sorteo'], 'id'))) === 9,
    'No se deben repetir canciones en el sorteo.'
);

$mix = validar_filtros('mix', ['calma', 'energia'], []);
$partidaMix = crear_sorteo_y_carton($catalogo, $mix, 15);
$emocionesCarton = array_count_values(array_column($partidaMix['carton'], 'emotion_slug'));
comprobar($emocionesCarton['calma'] === 5, 'El mix debe incluir cinco canciones de la primera emoción.');
comprobar($emocionesCarton['energia'] === 4, 'El mix debe incluir cuatro canciones de la segunda emoción.');
comprobar(count($partidaMix['sorteo']) === 15, 'El sorteo de quince debe tener quince canciones.');
comprobar(
    count(array_unique(array_column($partidaMix['sorteo'], 'id'))) === 15,
    'El sorteo de quince no debe repetir canciones.'
);
$partidaMixDoce = crear_sorteo_y_carton($catalogo, $mix, 12);
comprobar(
    count($partidaMixDoce['sorteo']) === 12,
    'El sorteo debe permitir cualquier cantidad entre nueve y quince.'
);

$temas = filtrar_canciones($catalogo, ['pop', 'clasicos'], ['alegria']);
comprobar($temas !== [], 'La combinación OR de temas debe encontrar canciones.');
comprobar(
    count(array_filter(
        $temas,
        static fn (array $cancion): bool => in_array($cancion['theme_slug'], ['pop', 'clasicos'], true)
            && $cancion['emotion_slug'] === 'alegria'
    )) === count($temas),
    'Los filtros de tema y emoción deben cruzarse.'
);

$disponibilidad = comprobar_disponibilidad($catalogo, $mix, 15);
comprobar($disponibilidad['disponible'] === true, 'El mix sin restricciones debe permitir 15 canciones.');
$simpleUnTema = validar_filtros('simple', ['calma'], ['pop']);
comprobar(
    comprobar_disponibilidad($catalogo, $simpleUnTema, 9)['disponible'] === true,
    'Una emoción y un tema deben permitir el cartón de nueve canciones.'
);
comprobar(
    comprobar_disponibilidad($catalogo, $simpleUnTema, 15)['disponible'] === false,
    'La disponibilidad debe contar también las canciones extra del sorteo.'
);
$mixUnTema = validar_filtros('mix', ['calma', 'energia'], ['pop']);
comprobar(
    comprobar_disponibilidad($catalogo, $mixUnTema, 15)['disponible'] === true,
    'El mix debe disponer de nueve canciones por emoción y permitir el sorteo de quince.'
);
comprobar(
    tiene_linea_horizontal([0, 1, 2]) && !tiene_linea_horizontal([0, 3, 6]),
    'La línea solo debe reconocer filas horizontales.'
);
comprobar(tiene_bingo(range(0, 8)), 'El bingo requiere las nueve casillas.');
comprobar(!tiene_bingo([0, 1, 2]), 'Una línea no debe contar como bingo.');

foreach ([8, 16] as $tamanoInvalido) {
    try {
        crear_sorteo_y_carton($catalogo, $simple, $tamanoInvalido);
        throw new RuntimeException('Se aceptó un tamaño de sorteo inválido.');
    } catch (ErrorApi $error) {
        comprobar($error->status === 422, 'Un tamaño inválido debe producir error 422.');
    }
}

echo "Reglas PHP: OK\n";

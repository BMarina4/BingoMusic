<?php
declare(strict_types=1);

function lista_slug_valida(mixed $valor, array $permitidos, int $maximo): bool
{
    if (!is_array($valor) || !array_is_list($valor) || count($valor) > $maximo) {
        return false;
    }

    foreach ($valor as $slug) {
        if (!is_string($slug) || !array_key_exists($slug, $permitidos)) {
            return false;
        }
    }

    return count(array_unique($valor)) === count($valor);
}

function validar_filtros(mixed $modo, mixed $emociones, mixed $temas): array
{
    if (!is_string($modo) || !in_array($modo, ['simple', 'mix'], true)) {
        throw new ErrorApi(422, 'invalid_mode', 'El modo debe ser simple o mix.');
    }

    $cantidadEmociones = $modo === 'simple' ? 1 : 2;
    if (
        !lista_slug_valida($emociones, EMOCIONES, $cantidadEmociones)
        || count($emociones) !== $cantidadEmociones
    ) {
        $mensaje = $modo === 'simple'
            ? 'El modo simple requiere una emoción.'
            : 'El modo mix requiere dos emociones diferentes.';
        throw new ErrorApi(422, 'invalid_emotions', $mensaje);
    }

    if (!lista_slug_valida($temas, TEMAS, count(TEMAS))) {
        throw new ErrorApi(422, 'invalid_themes', 'La lista de temas no es válida.');
    }

    return ['modo' => $modo, 'emociones' => $emociones, 'temas' => $temas];
}

function filtrar_canciones(array $catalogo, array $temas, array $emociones): array
{
    return array_values(array_filter(
        $catalogo,
        static function (array $cancion) use ($temas, $emociones): bool {
            $tema = $cancion['theme_slug'] ?? null;
            $emocion = $cancion['emotion_slug'] ?? null;

            return ($cancion['active'] ?? false) === true
                && is_string($tema)
                && is_string($emocion)
                && ($temas === [] || in_array($tema, $temas, true))
                && in_array($emocion, $emociones, true);
        }
    ));
}

function canciones_aleatorias(array $canciones): array
{
    shuffle($canciones);
    return $canciones;
}

function comprobar_disponibilidad(array $catalogo, array $filtros, int $totalSorteo): array
{
    $filtros = validar_filtros(
        $filtros['modo'] ?? null,
        $filtros['emociones'] ?? null,
        $filtros['temas'] ?? null
    );
    if ($totalSorteo < 9 || $totalSorteo > 15) {
        throw new ErrorApi(422, 'invalid_draw_size', 'El sorteo debe tener entre 9 y 15 canciones.');
    }

    $elegibles = filtrar_canciones($catalogo, $filtros['temas'], $filtros['emociones']);
    $conteos = [];
    foreach (EMOCIONES as $slug => $_datos) {
        $conteos[$slug] = count(filtrar_canciones($catalogo, $filtros['temas'], [$slug]));
    }

    if ($filtros['modo'] === 'simple') {
        $suficientes = count($elegibles) >= $totalSorteo;
    } else {
        $conteosMix = [];
        foreach ($filtros['emociones'] as $emocion) {
            $conteosMix[] = $conteos[$emocion];
        }
        $suficientes = $conteosMix[0] >= 5
            && $conteosMix[1] >= 4
            && count($elegibles) >= $totalSorteo;
    }

    return [
        'modo' => $filtros['modo'],
        'emociones' => $filtros['emociones'],
        'temas' => $filtros['temas'],
        'total_sorteo' => $totalSorteo,
        'canciones_elegibles' => count($elegibles),
        'conteos_emocion' => $conteos,
        'disponible' => $suficientes,
    ];
}

function crear_sorteo_y_carton(array $catalogo, array $filtros, int $totalSorteo): array
{
    $filtros = validar_filtros(
        $filtros['modo'] ?? null,
        $filtros['emociones'] ?? null,
        $filtros['temas'] ?? null
    );
    if ($totalSorteo < 9 || $totalSorteo > 15) {
        throw new ErrorApi(422, 'invalid_draw_size', 'El sorteo debe tener entre 9 y 15 canciones.');
    }

    $elegibles = filtrar_canciones($catalogo, $filtros['temas'], $filtros['emociones']);
    if ($filtros['modo'] === 'simple') {
        if (count($elegibles) < 9) {
            throw new ErrorApi(422, 'not_enough_songs', 'No hay 9 canciones para ese filtro.');
        }
        $carton = array_slice(canciones_aleatorias($elegibles), 0, 9);
    } else {
        $primera = array_values(array_filter(
            $elegibles,
            static fn (array $cancion): bool => $cancion['emotion_slug'] === $filtros['emociones'][0]
        ));
        $segunda = array_values(array_filter(
            $elegibles,
            static fn (array $cancion): bool => $cancion['emotion_slug'] === $filtros['emociones'][1]
        ));

        if (count($primera) < 5 || count($segunda) < 4) {
            throw new ErrorApi(422, 'not_enough_mix_songs', 'Faltan canciones para completar el mix 5 + 4.');
        }

        $carton = array_merge(
            array_slice(canciones_aleatorias($primera), 0, 5),
            array_slice(canciones_aleatorias($segunda), 0, 4)
        );
        $carton = canciones_aleatorias($carton);
    }

    $idsCarton = array_fill_keys(array_column($carton, 'id'), true);
    $extras = array_values(array_filter(
        $elegibles,
        static fn (array $cancion): bool => !isset($idsCarton[$cancion['id']])
    ));
    if (count($elegibles) < $totalSorteo || count($extras) < $totalSorteo - 9) {
        throw new ErrorApi(422, 'not_enough_draw_songs', 'No hay canciones distintas suficientes para ese sorteo.');
    }

    $sorteo = array_merge($carton, array_slice(canciones_aleatorias($extras), 0, $totalSorteo - 9));
    $sorteo = canciones_aleatorias($sorteo);
    $posicionesCarton = [];
    foreach ($carton as $posicion => $cancion) {
        $posicionesCarton[$cancion['id']] = $posicion;
    }
    foreach ($sorteo as $posicion => &$cancion) {
        $cancion['posicion_sorteo'] = $posicion + 1;
        $cancion['posicion_carton'] = $posicionesCarton[$cancion['id']] ?? null;
    }
    unset($cancion);

    return ['sorteo' => $sorteo, 'carton' => $carton];
}

function tiene_linea_horizontal(array $posicionesMarcadas): bool
{
    foreach ([[0, 1, 2], [3, 4, 5], [6, 7, 8]] as $fila) {
        if (count(array_intersect($fila, $posicionesMarcadas)) === 3) {
            return true;
        }
    }

    return false;
}

function tiene_bingo(array $posicionesMarcadas): bool
{
    return count(array_unique($posicionesMarcadas)) === 9
        && count(array_diff(range(0, 8), $posicionesMarcadas)) === 0;
}

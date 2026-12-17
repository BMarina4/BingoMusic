<?php
declare(strict_types=1);

function catalogo_activo(): array
{
    if (getenv('CATALOGO_DEMO') === '1') {
        return canciones_locales();
    }

    $base = rtrim((string) getenv('SUPABASE_URL'), '/');
    $clave = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($base === '' || $clave === '') {
        throw new ErrorApi(503, 'catalog_not_configured', 'El catálogo no está configurado.');
    }

    $consulta = http_build_query([
        'select' => 'id,title,artist,audio_path,theme_slug,emotion_slug,active',
        'active' => 'eq.true',
        'order' => 'id.asc',
    ]);
    $curl = curl_init("$base/rest/v1/canciones?$consulta");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $clave,
            'Accept: application/json',
        ],
    ]);
    $cuerpo = curl_exec($curl);
    $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($cuerpo === false || $estado !== 200) {
        error_log('[bingo] Supabase catálogo: ' . ($error ?: "HTTP $estado"));
        throw new ErrorApi(503, 'catalog_unavailable', 'El catálogo no está disponible.');
    }

    $filas = json_decode($cuerpo, true);
    if (!is_array($filas) || !array_is_list($filas)) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo devolvió un formato inesperado.');
    }

    $canciones = [];
    foreach ($filas as $fila) {
        $cancion = normalizar_cancion($fila);
        if ($cancion !== null) {
            $canciones[] = $cancion;
        }
    }
    return $canciones;
}

function normalizar_cancion(mixed $fila): ?array
{
    if (!is_array($fila)) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una canción con formato inesperado.');
    }
    if (($fila['active'] ?? false) !== true) {
        return null;
    }
    if (
        !is_int($fila['id'] ?? null)
        || !is_string($fila['title'] ?? null)
        || trim($fila['title']) === ''
        || !is_string($fila['artist'] ?? null)
        || trim($fila['artist']) === ''
        || !is_string($fila['theme_slug'] ?? null)
        || !array_key_exists($fila['theme_slug'], TEMAS)
        || !is_string($fila['emotion_slug'] ?? null)
        || !array_key_exists($fila['emotion_slug'], EMOCIONES)
    ) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una canción incompleta o con clasificación inválida.');
    }

    $ruta = $fila['audio_path'] ?? null;
    if (!is_string($ruta) || !preg_match('#^/audio/[a-z0-9-]+\.(mp3|ogg)$#', $ruta)) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una ruta de audio no permitida.');
    }

    return [
        'id' => $fila['id'],
        'title' => trim($fila['title']),
        'artist' => trim($fila['artist']),
        'audio_path' => $ruta,
        'theme_slug' => $fila['theme_slug'],
        'emotion_slug' => $fila['emotion_slug'],
        'active' => true,
    ];
}

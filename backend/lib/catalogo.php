<?php
declare(strict_types=1);

function pedir_catalogo_supabase(): array
{
    $base = rtrim((string) getenv('SUPABASE_URL'), '/');
    $clave = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($base === '' || $clave === '') {
        throw new ErrorApi(503, 'catalog_not_configured', 'El catálogo no está configurado');
    }

    $consulta = http_build_query([
        'select' => 'id,title,artist,audio_path,theme_slug,emotion_slug,active',
        'active' => 'eq.true',
        'order' => 'id.asc',
    ]);
    $curl = curl_init("$base/rest/v1/canciones?$consulta");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $clave,
            'Accept: application/json',
        ],
    ]);

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($body === false || $status !== 200) {
        error_log('[bingo] Supabase catálogo: ' . ($error ?: "HTTP $status"));
        throw new ErrorApi(503, 'catalog_unavailable', 'El catálogo no está disponible');
    }

    $filas = json_decode($body, true);
    if (!is_array($filas) || !array_is_list($filas)) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo devolvió un formato inesperado');
    }

    return $filas;
}

function normalizar_cancion(mixed $fila): ?array
{
    if (!is_array($fila)) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una canción con formato inesperado');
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
        || !es_tema_valido($fila['theme_slug'] ?? null)
        || !es_emocion_valida($fila['emotion_slug'] ?? null)
    ) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una canción incompleta o inválida');
    }

    $audio = $fila['audio_path'] ?? null;
    if (!is_string($audio) || preg_match('#^/audio/[a-z0-9-]+\.(mp3|ogg)$#', $audio) !== 1) {
        throw new ErrorApi(503, 'catalog_invalid', 'El catálogo contiene una ruta de audio no permitida');
    }

    return [
        'id' => $fila['id'],
        'title' => trim($fila['title']),
        'artist' => trim($fila['artist']),
        'audio_path' => $audio,
        'theme_slug' => $fila['theme_slug'],
        'emotion_slug' => $fila['emotion_slug'],
        'active' => true,
    ];
}

function obtener_catalogo(): array
{
    if (getenv('CATALOGO_DEMO') === '1') {
        return canciones_prueba();
    }

    $canciones = [];
    foreach (pedir_catalogo_supabase() as $fila) {
        $cancion = normalizar_cancion($fila);
        if ($cancion !== null) {
            $canciones[] = $cancion;
        }
    }

    return $canciones;
}

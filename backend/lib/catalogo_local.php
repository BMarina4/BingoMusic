<?php
declare(strict_types=1);

function canciones_locales(): array
{
    $directorio = directorio_audio_local();
    $archivos = glob($directorio . '/*.mp3');
    if ($archivos === false || $archivos === []) {
        throw new ErrorApi(503, 'local_audio_unavailable', 'No se encontraron canciones en public/audio.');
    }

    $duplicados = [
        '4k-hdr-the-greatest-showman-2017-a-million-dreams-part-1.mp3',
        'a-million-dreams-lyrics.mp3',
        'Bon Jovi - Bed Of Roses (Matthias Nebel)  The Voice of Germany 2018  Blind Auditions.mp3',
        'James Blunt - Monsters (Official Music Video) (256 kbps).mp3',
        'Jessie J - Flashlight (Lyrics) - copia.mp3',
        'in-the-night-oques-grasses-amb-lletra.mp3',
    ];
    $archivos = array_values(array_filter(
        $archivos,
        static fn (string $archivo): bool => !in_array(basename($archivo), $duplicados, true)
    ));
    sort($archivos, SORT_NATURAL | SORT_FLAG_CASE);

    $canciones = [];
    foreach ($archivos as $indice => $archivo) {
        $nombreArchivo = basename($archivo);
        [$titulo, $artista] = datos_audio_local($nombreArchivo);
        $nombreNormalizado = strtolower(strtr($nombreArchivo, [
            'À' => 'à', 'Á' => 'á', 'Ç' => 'ç', 'È' => 'è', 'É' => 'é',
            'Í' => 'í', 'Ñ' => 'ñ', 'Ò' => 'ò', 'Ó' => 'ó', 'Ú' => 'ú', 'Ü' => 'ü',
        ]));
        $canciones[] = [
            'id' => $indice + 1,
            'title' => $titulo,
            'artist' => $artista,
            'audio_path' => '/audio/' . rawurlencode($nombreArchivo),
            'theme_slug' => tema_audio_local($nombreNormalizado),
            'emotion_slug' => emocion_audio_local($nombreNormalizado),
            'active' => true,
        ];
    }

    return $canciones;
}

function directorio_audio_local(): string
{
    foreach ([dirname(__DIR__) . '/html/audio', dirname(__DIR__) . '/public/audio'] as $directorio) {
        if (is_dir($directorio)) {
            return $directorio;
        }
    }

    throw new ErrorApi(503, 'local_audio_unavailable', 'No se encontró la carpeta public/audio.');
}

function datos_audio_local(string $nombreArchivo): array
{
    $datosConocidos = [
        '15. Que tinguem sort - Oques Grasses i Claudia Oslé (Disc blanc) (320 kbps).mp3'
            => ['Que tinguem sort', 'Oques Grasses i Claudia Oslé'],
        'Antonio Banderas i Marta Ribera- Aquest eclipsi del cor _ Cantando en Catalán en La Marató de tv3 (320 kbps).mp3'
            => ['Aquest eclipsi del cor', 'Antonio Banderas i Marta Ribera'],
        'Guns N Roses Welcome to the Jungle Lyrics.mp4.mp3'
            => ['Welcome to the Jungle', "Guns N' Roses"],
        'Oques Grasses - Cul - Un dia no sé com (320 kbps).mp3'
            => ['Un dia no sé com', 'Oques Grasses'],
        'Ed Sheeran - Tenerife Sea (Lyrics) (HQ).mp3'
            => ['Tenerife Sea', 'Ed Sheeran'],
        'im-yours-jason-mraz-lyrics-included.mp3'
            => ["I'm Yours", 'Jason Mraz'],
        "OQUES GRASSES - CANÇÓ DE L'AIRE (Fans del Sol) (320 kbps).mp3"
            => ["Cançó de l'aire", 'Oques Grasses'],
    ];
    if (isset($datosConocidos[$nombreArchivo])) {
        return $datosConocidos[$nombreArchivo];
    }

    $nombre = pathinfo($nombreArchivo, PATHINFO_FILENAME);
    $nombre = preg_replace('/^\d+\.\s*/u', '', $nombre) ?? $nombre;
    $nombre = preg_replace('/\s*\([^)]*\d+\s*kbps[^)]*\)/iu', '', $nombre) ?? $nombre;
    $nombre = preg_replace('/\s*\([^)]*(?:kbps|lyrics|hq|video)[^)]*\)/iu', '', $nombre) ?? $nombre;
    $nombre = preg_replace('/\s*\[(?:lyrics)\]/iu', '', $nombre) ?? $nombre;
    $nombre = preg_replace('/\s*(?:official video|official music video|videoclip oficial|lyrics|letra|acords i lletra).*$/iu', '', $nombre) ?? $nombre;
    $nombre = trim(preg_replace('/\s+/u', ' ', str_replace('_', ' ', $nombre)) ?? $nombre);

    if (preg_match('/^(.+?)\s+[-–]\s+(.+)$/u', $nombre, $coincidencias) === 1) {
        return [trim($coincidencias[2]), trim($coincidencias[1])];
    }

    return [trim(str_replace('-', ' ', $nombre)), 'Archivo local'];
}

function tema_audio_local(string $nombre): string
{
    if (str_contains($nombre, 'greatest showman') || str_contains($nombre, 'dreamgirls')
        || str_contains($nombre, 'a million dreams') || str_contains($nombre, 'shallow')
        || str_contains($nombre, 'flashlight') || str_contains($nombre, 'dont wanna miss a thing')) {
        return 'cine';
    }
    if (str_contains($nombre, 'ellie goulding') || str_contains($nombre, 'papaoutai')
        || str_contains($nombre, 'in the night')) {
        return 'electronica';
    }
    if (str_contains($nombre, 'bon jovi') || str_contains($nombre, 'bon-jovi')
        || str_contains($nombre, 'bonnie tyler') || str_contains($nombre, 'europe -')
        || str_contains($nombre, 'guns n roses') || str_contains($nombre, 'aerosmith')
        || str_contains($nombre, 'james-brown') || str_contains($nombre, 'jerry-lee-lewis')
        || str_contains($nombre, 'lenny kravitz') || str_contains($nombre, 'mariah carey')
        || str_contains($nombre, 'la raiz')) {
        return 'clasicos';
    }
    return 'pop';
}

function emocion_audio_local(string $nombre): string
{
    $grupos = [
        'calma' => [
            'que tinguem sort', 'tenerife sea', 'it_is_realme', 'cant get you off my mind',
            'oques grasses - bancals', 'cançó de l\'aire', 'oques grasses - deixa',
            'vida d\'oferta', 'im-yours-jason-mraz', 'un dia no sé com',
        ],
        'energia' => [
            'its my life', 'something in the way you move', 'rock and roll',
            'rock the night', 'welcome to the jungle', 'look at me now', 'cresta',
            'elefants', 'goodline', 'més likes', 'wake up', 'great balls of fire',
            'what\'s the pressure', 'price tag', 'billionaire', 'entre poetas y presos',
        ],
        'tristeza' => [
            'someone like you', 'jar of hearts', 'jealous', 'monsters',
            'say something', 'stone cold', 'bed of roses',
        ],
        'esperanza' => [
            'rise up', 'creo en mi', 'part of me', 'a million dreams', 'serem ocells',
            'torno a ser jo', 'hijos de la tierra', 'creuant tempestes', 'a dios le pido',
        ],
        'nostalgia' => ['when we were young', 'story of my life', 'total eclipse'],
        'ternura' => ['girls like you', 'la gent que estimo', 'tu fas', 'vision of love'],
        'euforia' => ['dreamgirls', 'what\'s the pressure', 'look at me now', 'mes likes'],
        'melancolia' => ['shallow', 'aquest eclipsi del cor'],
        'rabia' => ['rolling in the deep', 'la raiz entre poetas y presos'],
    ];

    foreach ($grupos as $emocion => $fragmentos) {
        foreach ($fragmentos as $fragmento) {
            if (str_contains($nombre, $fragmento)) {
                return $emocion;
            }
        }
    }

    return 'alegria';
}

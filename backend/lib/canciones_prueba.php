<?php
declare(strict_types=1);

function canciones_prueba(): array
{
    return [
        [
            'id' => 1, 'title' => 'Lago de cristal', 'artist' => 'Orquesta Brisa',
            'audio_path' => '/audio/lago-de-cristal.mp3', 'theme_slug' => 'clasicos',
            'emotion_slug' => 'calma', 'active' => true,
        ],
        [
            'id' => 2, 'title' => 'Ruta nocturna', 'artist' => 'Turbo Kids',
            'audio_path' => '/audio/ruta-nocturna.mp3', 'theme_slug' => 'videojuegos',
            'emotion_slug' => 'energia', 'active' => true,
        ],
        [
            'id' => 3, 'title' => 'Domingo de sol', 'artist' => 'Los Satélites',
            'audio_path' => '/audio/domingo-de-sol.mp3', 'theme_slug' => 'pop',
            'emotion_slug' => 'alegria', 'active' => true,
        ],
        [
            'id' => 4, 'title' => 'Cinta de casete', 'artist' => 'Luna Llena',
            'audio_path' => '/audio/cinta-de-casete.mp3', 'theme_slug' => 'pop',
            'emotion_slug' => 'nostalgia', 'active' => true,
        ],
        [
            'id' => 5, 'title' => 'Jefe final', 'artist' => 'Turbo Kids',
            'audio_path' => '/audio/jefe-final.mp3', 'theme_slug' => 'videojuegos',
            'emotion_slug' => 'euforia', 'active' => true,
        ],
        [
            'id' => 6, 'title' => 'Pétalos', 'artist' => 'Studio Hikari',
            'audio_path' => '/audio/petalos.mp3', 'theme_slug' => 'anime',
            'emotion_slug' => 'ternura', 'active' => true,
        ],
        [
            'id' => 7, 'title' => 'Nuevo comienzo', 'artist' => 'Los Satélites',
            'audio_path' => '/audio/nuevo-comienzo.mp3', 'theme_slug' => 'cine',
            'emotion_slug' => 'esperanza', 'active' => true,
        ],
        [
            'id' => 8, 'title' => 'Drop infinito', 'artist' => 'Delta Sur',
            'audio_path' => '/audio/drop-infinito.mp3', 'theme_slug' => 'electronica',
            'emotion_slug' => 'energia', 'active' => true,
        ],
        [
            'id' => 9, 'title' => '<b>Prueba</b>', 'artist' => 'Artista de prueba',
            'audio_path' => '/audio/prueba.mp3', 'theme_slug' => 'pop',
            'emotion_slug' => 'alegria', 'active' => true,
        ],
    ];
}

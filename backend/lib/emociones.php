<?php
declare(strict_types=1);

const EMOCIONES = [
    'tristeza' => ['Tristeza', '#4679BD'],
    'alegria' => ['Alegría', '#E6B422'],
    'rabia' => ['Rabia', '#C74440'],
    'calma' => ['Calma', '#319B92'],
    'melancolia' => ['Melancolía', '#83749A'],
    'energia' => ['Energía', '#E87828'],
    'esperanza' => ['Esperanza', '#45965A'],
    'nostalgia' => ['Nostalgia', '#AB7955'],
    'euforia' => ['Euforia', '#C34C98'],
    'tension' => ['Tensión', '#7051A0'],
    'ternura' => ['Ternura', '#D4829C'],
    'sorpresa' => ['Sorpresa', '#2E9EB2'],
];

const TEMAS = [
    'videojuegos' => 'Videojuegos',
    'cine' => 'Cine y series',
    'anime' => 'Anime',
    'pop' => 'Pop',
    'electronica' => 'Electrónica',
    'clasicos' => 'Clásicos',
];

function es_emocion_valida(mixed $valor): bool
{
    return is_string($valor) && array_key_exists($valor, EMOCIONES);
}

function es_tema_valido(mixed $valor): bool
{
    return is_string($valor) && array_key_exists($valor, TEMAS);
}

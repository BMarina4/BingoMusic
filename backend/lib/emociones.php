<?php
declare(strict_types=1);

const EMOCIONES = [
    'tristeza' => 'Tristeza',
    'alegria' => 'Alegría',
    'rabia' => 'Rabia',
    'calma' => 'Calma',
    'melancolia' => 'Melancolía',
    'energia' => 'Energía',
    'esperanza' => 'Esperanza',
    'nostalgia' => 'Nostalgia',
    'euforia' => 'Euforia',
    'tension' => 'Tensión',
    'ternura' => 'Ternura',
    'sorpresa' => 'Sorpresa',
];

const TEMAS = [
    'videojuegos' => 'Videojuegos',
    'cine' => 'Cine y series',
    'anime' => 'Anime',
    'pop' => 'Pop',
    'electronica' => 'Electrónica',
    'clasicos' => 'Clásicos',
];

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

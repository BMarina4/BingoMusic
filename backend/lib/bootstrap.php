<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/emociones.php';
require_once __DIR__ . '/catalogo_local.php';
require_once __DIR__ . '/catalogo.php';
require_once __DIR__ . '/juego.php';
require_once __DIR__ . '/partidas.php';

iniciar_sesion();

<?php
declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

function comprobar_datos(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

$pdo = db();
comprobar_datos((int) $pdo->query('SELECT 1')->fetchColumn() === 1, 'MariaDB debe aceptar una consulta.');
comprobar_datos(
    $pdo->query("SHOW TABLES LIKE 'usuarios'")->fetchColumn() === 'usuarios',
    'Debe existir la tabla usuarios.'
);

$pdo->beginTransaction();
try {
    $insertar = $pdo->prepare(
        'INSERT INTO usuarios (email, alias, password_hash) VALUES (:email, :alias, :hash)'
    );
    $email = 'test-' . bin2hex(random_bytes(8)) . '@example.invalid';
    $valores = ['email' => $email, 'alias' => 'Prueba', 'hash' => password_hash('prueba', PASSWORD_DEFAULT)];
    $insertar->execute($valores);

    try {
        $insertar->execute($valores);
        throw new RuntimeException('MariaDB permitió un correo duplicado.');
    } catch (PDOException $error) {
        comprobar_datos($error->getCode() === '23000', 'El email duplicado debe incumplir UNIQUE.');
    }
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

$fila = normalizar_cancion(canciones_prueba()[0]);
comprobar_datos($fila !== null && $fila['theme_slug'] === 'clasicos', 'La canción válida debe normalizarse.');
$inactiva = canciones_prueba()[0];
$inactiva['active'] = false;
comprobar_datos(normalizar_cancion($inactiva) === null, 'Las canciones inactivas deben omitirse.');

putenv('CATALOGO_DEMO=1');
$demo = obtener_catalogo();
comprobar_datos(count($demo) === 9, 'El modo de prueba debe devolver el catálogo ficticio.');

putenv('CATALOGO_DEMO=0');
putenv('SUPABASE_URL=');
putenv('SUPABASE_PUBLISHABLE_KEY=');
try {
    obtener_catalogo();
    throw new RuntimeException('Un catálogo sin configurar no debe parecer una respuesta correcta.');
} catch (ErrorApi $error) {
    comprobar_datos(
        $error->status === 503 && $error->codigo === 'catalog_not_configured',
        'Un catálogo sin configurar debe responder 503 controlado.'
    );
}

echo "Datos: MariaDB, catálogo de prueba y configuración Supabase: OK\n";

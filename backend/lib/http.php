<?php
declare(strict_types=1);

final class ErrorApi extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $codigo,
        string $mensaje
    ) {
        parent::__construct($mensaje);
    }
}

function responder_json(mixed $datos, int $estado = 200): never
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['ok' => true, 'data' => $datos],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    );
    exit;
}

function responder_error(int $estado, string $codigo, string $mensaje): never
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['ok' => false, 'error' => ['code' => $codigo, 'message' => $mensaje]],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function exigir_metodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        throw new ErrorApi(405, 'method_not_allowed', "Solo admite $metodo");
    }
}

function leer_json(): array
{
    $texto = file_get_contents('php://input');
    try {
        $datos = json_decode($texto === false ? '' : $texto, false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new ErrorApi(400, 'invalid_json', 'El body debe ser un objeto JSON válido.');
    }
    if (!$datos instanceof stdClass) {
        throw new ErrorApi(400, 'invalid_json', 'El body debe ser un objeto JSON');
    }
    return get_object_vars($datos);
}

function ejecutar_api(callable $endpoint): never
{
    try {
        $endpoint();
        responder_error(500, 'no_response', 'El endpoint no devolvió respuesta');
    } catch (ErrorApi $error) {
        responder_error($error->status, $error->codigo, $error->getMessage());
    } catch (Throwable $error) {
        error_log('[bingo] ' . $error);
        responder_error(500, 'server_error', 'Error interno del servidor');
    }
}

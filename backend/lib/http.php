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

function responder_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['ok' => true, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function responder_error(int $status, string $codigo, string $mensaje): never
{
    http_response_code($status);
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
    $body = file_get_contents('php://input');
    $objeto = json_decode($body);
    if (!$objeto instanceof stdClass) {
        throw new ErrorApi(400, 'invalid_json', 'El body debe ser un objeto JSON');
    }

    $datos = json_decode($body, true);
    if (!is_array($datos)) {
        throw new ErrorApi(400, 'invalid_json', 'El body debe ser un objeto JSON');
    }

    return $datos;
}

function ejecutar_api(callable $endpoint): never
{
    try {
        $endpoint();
        responder_error(500, 'no_response', 'Sin respuesta');
    } catch (ErrorApi $e) {
        responder_error($e->status, $e->codigo, $e->getMessage());
    } catch (Throwable $e) {
        error_log('[bingo] ' . $e->getMessage());
        responder_error(500, 'server_error', 'Error interno del servidor');
    }
}

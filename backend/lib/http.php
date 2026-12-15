<?php
declare(strict_types=1);

final class ErrorApi extends RuntimeException
{
    public function __construct(
        public readonly int $estado,
        public readonly string $codigo,
        string $mensaje
    ) {
        parent::__construct($mensaje);
    }
}

function responderJson(array $contenido, int $estado = 200): never
{
    http_response_code($estado);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function responderErrorApi(ErrorApi $error): never
{
    responderJson([
        'ok' => false,
        'error' => [
            'code' => $error->codigo,
            'message' => $error->getMessage(),
        ],
    ], $error->estado);
}

function atenderApi(callable $accion): never
{
    try {
        $accion();
    } catch (ErrorApi $error) {
        responderErrorApi($error);
    } catch (Throwable $error) {
        error_log('[bingo] Error interno de API: ' . $error->getMessage());
        responderErrorApi(new ErrorApi(500, 'internal_error', 'Se produjo un error interno.'));
    }

    responderErrorApi(new ErrorApi(500, 'missing_response', 'La API no generó respuesta.'));
}

function exigirMetodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        throw new ErrorApi(405, 'method_not_allowed', "Esta ruta solo admite {$metodo}.");
    }
}

function leerJsonObjeto(): array
{
    $body = file_get_contents('php://input');
    if (!is_string($body)) {
        throw new ErrorApi(400, 'invalid_json', 'No se pudo leer el body.');
    }

    try {
        $datos = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new ErrorApi(400, 'invalid_json', 'El body debe ser JSON válido.');
    }

    if (!is_array($datos) || array_is_list($datos)) {
        throw new ErrorApi(400, 'invalid_body', 'Se esperaba un objeto JSON.');
    }

    return $datos;
}

<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../lib/catalogo.php';
require_once __DIR__ . '/../../lib/juego.php';

function responderErrorDisponibilidad(int $estado, string $codigo, string $mensaje): void
{
    http_response_code($estado);

    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => $codigo,
            'message' => $mensaje,
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderErrorDisponibilidad(
        405,
        'method_not_allowed',
        'Esta ruta solo admite POST.'
    );
}

$body = file_get_contents('php://input');
if (!is_string($body)) {
    responderErrorDisponibilidad(400, 'invalid_json', 'No se pudo leer el body.');
}

try {
    $datos = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $error) {
    responderErrorDisponibilidad(400, 'invalid_json', 'El body debe ser JSON válido.');
}

if (!is_array($datos) || array_is_list($datos)) {
    responderErrorDisponibilidad(400, 'invalid_body', 'Se esperaba un objeto JSON.');
}

$temas = $datos['themes'] ?? [];
$modo = $datos['mode'] ?? 'simple';

if (!is_string($modo) || !in_array($modo, ['simple', 'mix'], true)) {
    responderErrorDisponibilidad(422, 'invalid_mode', 'El modo no es válido.');
}

if (!is_array($temas) || !array_is_list($temas)) {
    responderErrorDisponibilidad(422, 'invalid_themes', 'Los temas deben ser una lista.');
}

foreach ($temas as $tema) {
    if (!is_string($tema) || !in_array($tema, temasPermitidos(), true)) {
        responderErrorDisponibilidad(422, 'invalid_themes', 'Hay un tema no válido.');
    }
}

if ($modo === 'simple') {
    $emocion = $datos['emotion'] ?? null;
    if (!is_string($emocion) || !in_array($emocion, emocionesPermitidas(), true)) {
        responderErrorDisponibilidad(422, 'invalid_emotion', 'La emoción no es válida.');
    }
    $emociones = [$emocion];
} else {
    $emociones = $datos['emotions'] ?? null;
    if (!is_array($emociones) || !array_is_list($emociones) || count($emociones) !== 2) {
        responderErrorDisponibilidad(422, 'invalid_emotions', 'El modo mix necesita dos emociones.');
    }
}

try {
    $catalogo = obtenerCatalogoActual();
    $disponibilidad = evaluarDisponibilidad($catalogo, $modo, $emociones, $temas);
} catch (InvalidArgumentException $error) {
    responderErrorDisponibilidad(422, 'invalid_selection', $error->getMessage());
} catch (ErrorCatalogo $error) {
    error_log('[bingo] No se pudo comprobar el catálogo: ' . $error->getMessage());
    responderErrorDisponibilidad(503, 'catalog_unavailable', 'El catálogo no está disponible.');
}

echo json_encode([
    'ok' => true,
    'data' => [
        'mode' => $modo,
        'emotion' => $emociones[0],
        'emotions' => $emociones,
        'themes' => $temas,
        'available' => $disponibilidad['available'],
        'eligible_count' => $disponibilidad['eligible_count'],
        'required_count' => $disponibilidad['required_count'],
        'counts_by_emotion' => $disponibilidad['counts_by_emotion'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

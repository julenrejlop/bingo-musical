<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/catalogo.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);

    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => 'method_not_allowed',
            'message' => 'Esta ruta solo admite GET.',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    exit;
}

try {
    $canciones = obtenerCatalogoActual();
} catch (ErrorCatalogo $error) {
    error_log('[bingo] No se pudo obtener el catálogo: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => 'catalog_unavailable',
            'message' => 'El catálogo no está disponible.',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

echo json_encode([
    'ok' => true,
    'data' => $canciones,
], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

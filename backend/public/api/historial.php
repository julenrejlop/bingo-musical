<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/partidas.php';
atenderApi(static function (): void {
    exigirMetodo('GET'); $uid = exigirUsuarioAutenticado(); $db = obtenerConexion();
    $consulta = $db->prepare(
        'SELECT id, modo, filtros_json, ronda, total_sorteo, version, estado, linea, creado_en '
        . 'FROM partidas WHERE usuario_id = :uid ORDER BY creado_en DESC LIMIT 50'
    );
    $consulta->execute(['uid' => $uid]); $items = [];
    foreach ($consulta->fetchAll() as $row) {
        $filtros = json_decode($row['filtros_json'], true) ?: [];
        $items[] = [
            'id' => (int) $row['id'], 'mode' => $row['modo'], 'emotions' => $filtros['emotions'] ?? [],
            'themes' => $filtros['themes'] ?? [], 'round' => (int) $row['ronda'],
            'drawTotal' => (int) $row['total_sorteo'], 'status' => $row['estado'],
            'line' => (bool) $row['linea'], 'createdAt' => $row['creado_en'],
        ];
    }
    responderJson(['ok' => true, 'data' => $items]);
});

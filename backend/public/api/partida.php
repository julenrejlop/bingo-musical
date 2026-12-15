<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/partidas.php';
atenderApi(static function (): void {
    exigirMetodo('GET');
    $uid = exigirUsuarioAutenticado();
    $db = obtenerConexion();
    responderJson(['ok' => true, 'data' => vistaPartida(cargarPartida($db, leerIdPartida(), $uid))]);
});

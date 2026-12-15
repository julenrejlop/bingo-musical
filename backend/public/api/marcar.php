<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/partidas.php';
atenderApi(static function (): void {
    exigirMetodo('POST'); exigirTokenCsrf(); $uid = exigirUsuarioAutenticado(); $datos = leerJsonObjeto();
    $id = $datos['gameId'] ?? null; $posicion = $datos['position'] ?? null;
    if (!is_int($id) || $id < 1 || !is_int($posicion)) {
        throw new ErrorApi(400, 'invalid_mark', 'Envía un gameId y una position válidos.');
    }
    $db = obtenerConexion(); $db->beginTransaction();
    try {
        $partida = cargarPartida($db, $id, $uid, true); exigirVersionPartida($partida, $datos);
        $partida = marcarCasilla($partida, $posicion); $partida['id'] = $id;
        guardarEstadoPartida($db, $id, $partida); $db->commit();
        responderJson(['ok' => true, 'data' => vistaPartida($partida)]);
    } catch (Throwable $error) {
        if ($db->inTransaction()) { $db->rollBack(); }
        if ($error instanceof ErrorReglaBingo) { throw convertirErrorRegla($error); } throw $error;
    }
});

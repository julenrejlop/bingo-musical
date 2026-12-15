<?php
declare(strict_types=1);
require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/partidas.php';
atenderApi(static function (): void {
    exigirMetodo('POST'); exigirTokenCsrf(); $uid = exigirUsuarioAutenticado(); $datos = leerJsonObjeto();
    $id = $datos['gameId'] ?? null;
    if (!is_int($id) || $id < 1) { throw new ErrorApi(400, 'invalid_game_id', 'Envía un gameId válido.'); }
    $db = obtenerConexion(); $db->beginTransaction();
    try {
        $partida = cargarPartida($db, $id, $uid, true); exigirVersionPartida($partida, $datos);
        $resultado = avanzarSorteo($partida); $partida = $resultado['partida']; $partida['id'] = $id;
        guardarEstadoPartida($db, $id, $partida); $db->commit();
        responderJson(['ok' => true, 'data' => ['game' => vistaPartida($partida), 'song' => $resultado['cancion']]]);
    } catch (Throwable $error) {
        if ($db->inTransaction()) { $db->rollBack(); }
        if ($error instanceof ErrorReglaBingo) { throw convertirErrorRegla($error); } throw $error;
    }
});

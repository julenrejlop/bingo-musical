<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/partidas.php';
require_once __DIR__ . '/../../lib/catalogo.php';

atenderApi(static function (): void {
    exigirMetodo('POST');
    exigirTokenCsrf();
    $usuarioId = exigirUsuarioAutenticado();
    $datos = leerJsonObjeto();
    $requestId = $datos['requestId'] ?? null;
    if (!is_string($requestId) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $requestId)) {
        throw new ErrorApi(422, 'invalid_request_id', 'Envía un requestId UUID válido.');
    }
    $modo = $datos['mode'] ?? 'simple';
    $emociones = $modo === 'mix' ? ($datos['emotions'] ?? null) : [($datos['emotion'] ?? null)];
    $temas = $datos['themes'] ?? [];
    if (!is_string($modo) || !is_array($emociones) || !array_is_list($emociones)
        || !is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(422, 'invalid_selection', 'La selección enviada no es válida.');
    }

    $db = obtenerConexion();
    $db->beginTransaction();
    try {
        $consulta = $db->prepare('SELECT id FROM partidas WHERE usuario_id = :uid AND request_id = :rid');
        $consulta->execute(['uid' => $usuarioId, 'rid' => $requestId]);
        $existente = $consulta->fetchColumn();
        if ($existente !== false) {
            $partida = cargarPartida($db, (int) $existente, $usuarioId);
            $db->commit();
            responderJson(['ok' => true, 'data' => vistaPartida($partida)], 200);
        }

        $partida = crearPartida(obtenerCatalogoActual(), $modo, $emociones, $temas);
        $insert = $db->prepare(
            'INSERT INTO partidas (usuario_id, modo, filtros_json, ronda, total_sorteo, version, estado, linea, request_id) '
            . 'VALUES (:uid, :modo, :filtros, 0, :total, 1, :estado, 0, :rid)'
        );
        $insert->execute([
            'uid' => $usuarioId, 'modo' => $modo,
            'filtros' => json_encode(['emotions' => $emociones, 'themes' => $temas], JSON_THROW_ON_ERROR),
            'total' => $partida['total_sorteo'], 'estado' => 'active', 'rid' => $requestId,
        ]);
        $partidaId = (int) $db->lastInsertId();
        $partida['id'] = $partidaId;
        $songInsert = $db->prepare(
            'INSERT INTO partida_canciones (partida_id, origen_id, title, artist, audio_path, theme_slug, emotion_slug, '
            . 'posicion_sorteo, posicion_carton, marcada) VALUES (:pid, :origen, :title, :artist, :audio, :theme, :emotion, :draw, :card, 0)'
        );
        foreach ($partida['sorteo'] as $song) {
            $songInsert->execute([
                'pid' => $partidaId, 'origen' => $song['id'], 'title' => $song['title'], 'artist' => $song['artist'],
                'audio' => $song['audio_path'] ?? null, 'theme' => $song['theme_slug'], 'emotion' => $song['emotion_slug'],
                'draw' => $song['posicion_sorteo'], 'card' => $song['posicion_carton'],
            ]);
        }
        $db->commit();
        responderJson(['ok' => true, 'data' => vistaPartida($partida)], 201);
    } catch (Throwable $error) {
        if ($db->inTransaction()) { $db->rollBack(); }
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            $consulta = $db->prepare('SELECT id FROM partidas WHERE usuario_id = :uid AND request_id = :rid');
            $consulta->execute(['uid' => $usuarioId, 'rid' => $requestId]);
            $idExistente = $consulta->fetchColumn();
            if ($idExistente !== false) {
                responderJson([
                    'ok' => true,
                    'data' => vistaPartida(cargarPartida($db, (int) $idExistente, $usuarioId)),
                ]);
            }
        }
        if ($error instanceof ErrorReglaBingo) { throw convertirErrorRegla($error); }
        if ($error instanceof ErrorCatalogo) {
            throw new ErrorApi(503, 'catalog_unavailable', 'El catálogo no está disponible.');
        }
        if ($error instanceof InvalidArgumentException) {
            throw new ErrorApi(422, 'invalid_selection', $error->getMessage());
        }
        throw $error;
    }
});

<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/juego.php';

function exigirUsuarioAutenticado(): int
{
    $usuarioId = idUsuarioSesion();
    if ($usuarioId === null) {
        throw new ErrorApi(401, 'unauthorized', 'Inicia sesión para continuar.');
    }
    return $usuarioId;
}

function leerIdPartida(): int
{
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!is_int($id) || $id < 1) {
        throw new ErrorApi(400, 'invalid_game_id', 'El identificador de partida no es válido.');
    }
    return $id;
}

function cargarPartida(PDO $db, int $partidaId, int $usuarioId, bool $bloquear = false): array
{
    $sql = 'SELECT id, usuario_id, modo, filtros_json, ronda, total_sorteo, version, estado, linea '
        . 'FROM partidas WHERE id = :id AND usuario_id = :usuario_id';
    if ($bloquear) {
        $sql .= ' FOR UPDATE';
    }
    $consulta = $db->prepare($sql);
    $consulta->execute(['id' => $partidaId, 'usuario_id' => $usuarioId]);
    $fila = $consulta->fetch();
    if (!is_array($fila)) {
        throw new ErrorApi(404, 'game_not_found', 'No se encontró esa partida.');
    }

    $consulta = $db->prepare(
        'SELECT origen_id AS id, title, artist, audio_path, theme_slug, emotion_slug, '
        . 'posicion_sorteo, posicion_carton, marcada FROM partida_canciones '
        . 'WHERE partida_id = :id ORDER BY posicion_sorteo'
    );
    $consulta->execute(['id' => $partidaId]);
    $sorteo = [];
    $carton = [];
    $marcadas = [];
    foreach ($consulta->fetchAll() as $cancion) {
        $cancion['id'] = (int) $cancion['id'];
        $cancion['posicion_sorteo'] = (int) $cancion['posicion_sorteo'];
        $cancion['posicion_carton'] = $cancion['posicion_carton'] === null
            ? null : (int) $cancion['posicion_carton'];
        $cancion['active'] = true;
        if ((bool) $cancion['marcada']) {
            $marcadas[] = $cancion['posicion_carton'];
        }
        if ($cancion['posicion_carton'] !== null) {
            $carton[] = $cancion;
        }
        $sorteo[] = $cancion;
    }

    try {
        $filtros = json_decode($fila['filtros_json'], true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new ErrorApi(500, 'corrupt_game', 'Los filtros guardados no se pueden leer.');
    }

    return [
        'id' => (int) $fila['id'],
        'modo' => $fila['modo'],
        'emociones' => $filtros['emotions'] ?? [],
        'temas' => $filtros['themes'] ?? [],
        'ronda' => (int) $fila['ronda'],
        'total_sorteo' => (int) $fila['total_sorteo'],
        'version' => (int) $fila['version'],
        'estado' => $fila['estado'],
        'linea' => (bool) $fila['linea'],
        'marcadas' => $marcadas,
        'carton' => $carton,
        'sorteo' => $sorteo,
    ];
}

function guardarEstadoPartida(PDO $db, int $partidaId, array $partida): void
{
    $update = $db->prepare(
        'UPDATE partidas SET ronda = :ronda, version = :version, estado = :estado, linea = :linea '
        . 'WHERE id = :id'
    );
    $update->execute([
        'ronda' => $partida['ronda'], 'version' => $partida['version'],
        'estado' => $partida['estado'], 'linea' => $partida['linea'] ? 1 : 0, 'id' => $partidaId,
    ]);

    $marcadas = array_fill_keys($partida['marcadas'], true);
    $updateMarca = $db->prepare(
        'UPDATE partida_canciones SET marcada = :marcada '
        . 'WHERE partida_id = :partida_id AND posicion_carton = :posicion'
    );
    foreach ($partida['carton'] as $cancion) {
        $updateMarca->execute([
            'marcada' => isset($marcadas[$cancion['posicion_carton']]) ? 1 : 0,
            'partida_id' => $partidaId,
            'posicion' => $cancion['posicion_carton'],
        ]);
    }
}

function exigirVersionPartida(array $partida, array $datos): void
{
    $version = $datos['version'] ?? null;
    if (!is_int($version) || $version !== $partida['version']) {
        throw new ErrorApi(409, 'stale_version', 'La partida ha cambiado; vuelve a cargarla.');
    }
}

function convertirErrorRegla(ErrorReglaBingo $error): ErrorApi
{
    $estado = match ($error->codigo) {
        'not_drawn_yet', 'already_marked', 'invalid_position' => 422,
        'game_finished', 'draw_complete' => 409,
        default => 422,
    };
    return new ErrorApi($estado, $error->codigo, $error->getMessage());
}

function vistaPartida(array $partida): array
{
    $cancionActual = null;
    if ($partida['ronda'] > 0) {
        $cancionActual = $partida['sorteo'][$partida['ronda'] - 1];
    }
    return [
        'id' => $partida['id'] ?? null,
        'mode' => $partida['modo'], 'emotions' => $partida['emociones'], 'themes' => $partida['temas'],
        'round' => $partida['ronda'], 'drawTotal' => $partida['total_sorteo'],
        'version' => $partida['version'], 'status' => $partida['estado'], 'line' => $partida['linea'],
        'marked' => $partida['marcadas'], 'card' => $partida['carton'],
        'currentSong' => $cancionActual,
    ];
}

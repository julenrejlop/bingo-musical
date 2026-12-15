<?php
declare(strict_types=1);

require_once __DIR__ . '/taxonomia.php';

final class ErrorReglaBingo extends RuntimeException
{
    public function __construct(
        public readonly string $codigo,
        string $mensaje
    ) {
        parent::__construct($mensaje);
    }
}

/** devuelve canciones activas segun las emociones y temas elegidos. */
function filtrarCanciones(array $catalogo, array $emociones, array $temas = []): array
{
    return array_values(array_filter(
        $catalogo,
        static function (array $cancion) use ($emociones, $temas): bool {
            if (($cancion['active'] ?? false) !== true) {
                return false;
            }

            if (!in_array($cancion['emotion_slug'] ?? null, $emociones, true)) {
                return false;
            }

            return $temas === []
                || in_array($cancion['theme_slug'] ?? null, $temas, true);
        }
    ));
}

/** comprueba si hay canciones suficientes para el modo elegido. */
function evaluarDisponibilidad(
    array $catalogo,
    string $modo,
    array $emociones,
    array $temas = []
): array {
    validarSeleccionJuego($modo, $emociones, $temas);

    $elegibles = filtrarCanciones($catalogo, $emociones, $temas);
    $conteoPorEmocion = [];

    foreach ($emociones as $emocion) {
        $conteoPorEmocion[$emocion] = count(array_filter(
            $elegibles,
            static fn (array $cancion): bool => $cancion['emotion_slug'] === $emocion
        ));
    }

    $disponible = $modo === 'simple'
        ? count($elegibles) >= 9
        : ($conteoPorEmocion[$emociones[0]] >= 5
            && $conteoPorEmocion[$emociones[1]] >= 4);

    return [
        'available' => $disponible,
        'eligible_count' => count($elegibles),
        'required_count' => 9,
        'counts_by_emotion' => $conteoPorEmocion,
    ];
}

/** crea el carton y el orden del sorteo sin repetir canciones. */
function crearPartida(
    array $catalogo,
    string $modo,
    array $emociones,
    array $temas = []
): array {
    $disponibilidad = evaluarDisponibilidad($catalogo, $modo, $emociones, $temas);

    if (!$disponibilidad['available']) {
        throw new ErrorReglaBingo(
            'not_enough_songs',
            'No hay suficientes canciones activas para esa selección.'
        );
    }

    $elegibles = filtrarCanciones($catalogo, $emociones, $temas);

    if ($modo === 'simple') {
        $cancionesCarton = $elegibles;
        shuffle($cancionesCarton);
        $cancionesCarton = array_slice($cancionesCarton, 0, 9);
    } else {
        $cancionesCarton = [];
        $cantidades = [5, 4];

        foreach ($emociones as $indice => $emocion) {
            $grupo = array_values(array_filter(
                $elegibles,
                static fn (array $cancion): bool => $cancion['emotion_slug'] === $emocion
            ));
            shuffle($grupo);
            $cancionesCarton = array_merge(
                $cancionesCarton,
                array_slice($grupo, 0, $cantidades[$indice])
            );
        }

        shuffle($cancionesCarton);
    }

    $carton = [];
    $idsCarton = [];
    foreach ($cancionesCarton as $posicion => $cancion) {
        $cancion['posicion_carton'] = $posicion;
        $carton[] = $cancion;
        $idsCarton[(string) $cancion['id']] = true;
    }

    $restantes = array_values(array_filter(
        $elegibles,
        static fn (array $cancion): bool => !isset($idsCarton[(string) $cancion['id']])
    ));
    shuffle($restantes);

    $totalSorteo = random_int(9, min(15, count($elegibles)));
    $extrasNecesarias = $totalSorteo - count($carton);
    $sorteo = $carton;

    foreach (array_slice($restantes, 0, $extrasNecesarias) as $cancion) {
        $cancion['posicion_carton'] = null;
        $sorteo[] = $cancion;
    }

    shuffle($sorteo);
    foreach ($sorteo as $indice => &$cancion) {
        $cancion['posicion_sorteo'] = $indice + 1;
    }
    unset($cancion);

    return [
        'modo' => $modo,
        'emociones' => $emociones,
        'temas' => $temas,
        'ronda' => 0,
        'total_sorteo' => count($sorteo),
        'version' => 1,
        'estado' => 'active',
        'linea' => false,
        'marcadas' => [],
        'carton' => $carton,
        'sorteo' => $sorteo,
    ];
}

/** avanza una ronda y devuelve la cancion que acaba de salir. */
function avanzarSorteo(array $partida): array
{
    if (($partida['estado'] ?? null) !== 'active') {
        throw new ErrorReglaBingo('game_finished', 'La partida ya no está activa.');
    }

    if ($partida['ronda'] >= $partida['total_sorteo']) {
        throw new ErrorReglaBingo('draw_complete', 'Ya han salido todas las canciones.');
    }

    $partida['ronda']++;
    $partida['version']++;

    return [
        'partida' => $partida,
        'cancion' => $partida['sorteo'][$partida['ronda'] - 1],
    ];
}

/** marca una casilla si la cancion ya salio en el sorteo. */
function marcarCasilla(array $partida, int $posicion): array
{
    if (($partida['estado'] ?? null) !== 'active') {
        throw new ErrorReglaBingo('game_finished', 'La partida ya no está activa.');
    }

    if ($posicion < 0 || $posicion > 8) {
        throw new ErrorReglaBingo('invalid_position', 'La posición debe estar entre 0 y 8.');
    }

    if (in_array($posicion, $partida['marcadas'], true)) {
        throw new ErrorReglaBingo('already_marked', 'Esa casilla ya está marcada.');
    }

    $cancionDelCarton = null;
    foreach ($partida['carton'] as $cancion) {
        if ($cancion['posicion_carton'] === $posicion) {
            $cancionDelCarton = $cancion;
            break;
        }
    }

    if ($cancionDelCarton === null) {
        throw new ErrorReglaBingo('invalid_position', 'La casilla no pertenece al cartón.');
    }

    $yaSalio = false;
    foreach ($partida['sorteo'] as $cancion) {
        if (
            $cancion['id'] === $cancionDelCarton['id']
            && $cancion['posicion_sorteo'] <= $partida['ronda']
        ) {
            $yaSalio = true;
            break;
        }
    }

    if (!$yaSalio) {
        throw new ErrorReglaBingo('not_drawn_yet', 'Esa canción todavía no ha salido.');
    }

    $partida['marcadas'][] = $posicion;
    $partida['linea'] = tieneLinea($partida['marcadas']);
    $partida['version']++;

    if (tieneBingo($partida['marcadas'])) {
        $partida['estado'] = 'won';
    }

    return $partida;
}

function tieneLinea(array $posicionesMarcadas): bool
{
    $marcadas = array_fill_keys($posicionesMarcadas, true);

    foreach ([[0, 1, 2], [3, 4, 5], [6, 7, 8]] as $fila) {
        if (isset($marcadas[$fila[0]], $marcadas[$fila[1]], $marcadas[$fila[2]])) {
            return true;
        }
    }

    return false;
}

function tieneBingo(array $posicionesMarcadas): bool
{
    return count(array_unique($posicionesMarcadas)) === 9;
}

function validarSeleccionJuego(string $modo, array $emociones, array $temas): void
{
    if (!in_array($modo, ['simple', 'mix'], true)) {
        throw new InvalidArgumentException('El modo debe ser simple o mix.');
    }

    $emocionesNecesarias = $modo === 'simple' ? 1 : 2;
    if (count($emociones) !== $emocionesNecesarias) {
        throw new InvalidArgumentException('La cantidad de emociones no coincide con el modo.');
    }

    foreach ($emociones as $emocion) {
        if (!is_string($emocion) || !in_array($emocion, emocionesPermitidas(), true)) {
            throw new InvalidArgumentException('Hay una emoción no permitida.');
        }
    }

    if (count(array_unique($emociones)) !== count($emociones)) {
        throw new InvalidArgumentException('En modo mix las emociones deben ser distintas.');
    }

    foreach ($temas as $tema) {
        if (!is_string($tema) || !in_array($tema, temasPermitidos(), true)) {
            throw new InvalidArgumentException('Hay un tema no permitido.');
        }
    }
}

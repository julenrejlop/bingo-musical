<?php
declare(strict_types=1);

require_once __DIR__ . '/taxonomia.php';

final class ErrorCatalogo extends RuntimeException
{
}

/** consulta las canciones activas de supabase. */
function pedirCatalogoSupabase(): array
{
    $urlBase = rtrim((string) getenv('SUPABASE_URL'), '/');
    $clave = (string) getenv('SUPABASE_PUBLISHABLE_KEY');

    if ($urlBase === '' || $clave === '') {
        throw new ErrorCatalogo('El catálogo de Supabase no está configurado.');
    }

    $consulta = http_build_query([
        'select' => 'id,title,artist,audio_path,theme_slug,emotion_slug,active',
        'active' => 'eq.true',
        'order' => 'id.asc',
    ]);

    $curl = curl_init("{$urlBase}/rest/v1/canciones?{$consulta}");
    if ($curl === false) {
        throw new ErrorCatalogo('No se pudo iniciar la consulta del catálogo.');
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            "apikey: {$clave}",
            'Accept: application/json',
        ],
    ]);

    $body = curl_exec($curl);
    $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $errorCurl = curl_error($curl);

    if ($body === false) {
        error_log('[bingo] No se pudo consultar Supabase: ' . $errorCurl);
        throw new ErrorCatalogo('El catálogo no está disponible.');
    }

    if ($estado !== 200) {
        error_log("[bingo] Supabase respondió HTTP {$estado} al consultar el catálogo.");
        throw new ErrorCatalogo('El catálogo no está disponible.');
    }

    try {
        $filas = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        error_log('[bingo] Supabase devolvió JSON no válido.');
        throw new ErrorCatalogo('El catálogo devolvió una respuesta no válida.');
    }

    if (!is_array($filas) || !array_is_list($filas)) {
        throw new ErrorCatalogo('El catálogo devolvió un formato inesperado.');
    }

    $canciones = [];
    foreach ($filas as $fila) {
        $cancion = normalizarCancionSupabase($fila);
        if ($cancion !== null) {
            $canciones[] = $cancion;
        }
    }

    return $canciones;
}

/** usa el catalogo de prueba si supabase aun no esta configurado. */
function obtenerCatalogoActual(): array
{
    $urlBase = trim((string) getenv('SUPABASE_URL'));
    $clave = trim((string) getenv('SUPABASE_PUBLISHABLE_KEY'));

    if ($urlBase === '' && $clave === '') {
        require_once __DIR__ . '/canciones_prueba.php';
        return obtenerCancionesPrueba();
    }

    return pedirCatalogoSupabase();
}

function normalizarCancionSupabase(mixed $fila): ?array
{
    if (!is_array($fila) || ($fila['active'] ?? false) !== true) {
        return null;
    }

    $id = $fila['id'] ?? null;
    $titulo = $fila['title'] ?? null;
    $artista = $fila['artist'] ?? null;
    $tema = $fila['theme_slug'] ?? null;
    $emocion = $fila['emotion_slug'] ?? null;
    $rutaAudio = $fila['audio_path'] ?? null;

    if (
        !is_int($id)
        || $id < 1
        || !is_string($titulo)
        || trim($titulo) === ''
        || !is_string($artista)
        || trim($artista) === ''
        || !is_string($tema)
        || !in_array($tema, temasPermitidos(), true)
        || !is_string($emocion)
        || !in_array($emocion, emocionesPermitidas(), true)
    ) {
        return null;
    }

    $audioValido = is_string($rutaAudio)
        && preg_match('#^/audio/[a-z0-9_-]+\.(mp3|ogg)$#', $rutaAudio) === 1;

    return [
        'id' => $id,
        'title' => trim($titulo),
        'artist' => trim($artista),
        'audio_path' => $audioValido ? $rutaAudio : null,
        'theme_slug' => $tema,
        'emotion_slug' => $emocion,
        'active' => true,
    ];
}

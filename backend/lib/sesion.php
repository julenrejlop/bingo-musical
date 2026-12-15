<?php
declare(strict_types=1);

require_once __DIR__ . '/http.php';

function iniciarSesionBingo(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('BINGOSESSID');

    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new ErrorApi(500, 'session_unavailable', 'No se pudo iniciar la sesión.');
    }

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

function tokenCsrfActual(): string
{
    iniciarSesionBingo();
    return (string) $_SESSION['csrf_token'];
}

function exigirTokenCsrf(): void
{
    iniciarSesionBingo();
    $recibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $esperado = $_SESSION['csrf_token'] ?? '';

    if (
        !is_string($recibido)
        || !is_string($esperado)
        || $esperado === ''
        || !hash_equals($esperado, $recibido)
    ) {
        throw new ErrorApi(403, 'csrf_invalid', 'El token CSRF no es válido.');
    }
}

function idUsuarioSesion(): ?int
{
    iniciarSesionBingo();
    $id = $_SESSION['user_id'] ?? null;
    return is_int($id) && $id > 0 ? $id : null;
}

function rotarSesionTrasLogin(int $usuarioId): string
{
    iniciarSesionBingo();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $usuarioId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function destruirSesionBingo(): void
{
    iniciarSesionBingo();
    $_SESSION = [];

    $parametros = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametros['path'],
        'domain' => $parametros['domain'],
        'secure' => $parametros['secure'],
        'httponly' => $parametros['httponly'],
        'samesite' => $parametros['samesite'] ?? 'Lax',
    ]);

    session_destroy();
}

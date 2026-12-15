<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/sesion.php';
require_once __DIR__ . '/../../lib/db.php';

atenderApi(static function (): void {
    exigirMetodo('GET');
    iniciarSesionBingo();

    $usuarioPublico = null;
    $usuarioId = idUsuarioSesion();
    if ($usuarioId !== null) {
        $consulta = obtenerConexion()->prepare(
            'SELECT id, email, alias FROM usuarios WHERE id = :id LIMIT 1'
        );
        $consulta->execute(['id' => $usuarioId]);
        $usuario = $consulta->fetch();

        if (is_array($usuario)) {
            $usuarioPublico = [
                'id' => (int) $usuario['id'],
                'email' => $usuario['email'],
                'alias' => $usuario['alias'],
            ];
        } else {
            unset($_SESSION['user_id']);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    responderJson([
        'ok' => true,
        'data' => [
            'user' => $usuarioPublico,
            'csrfToken' => tokenCsrfActual(),
        ],
    ]);
});

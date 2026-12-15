<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/http.php';
require_once __DIR__ . '/../../lib/sesion.php';
require_once __DIR__ . '/../../lib/db.php';

atenderApi(static function (): void {
    exigirMetodo('POST');
    exigirTokenCsrf();
    $datos = leerJsonObjeto();

    $email = $datos['email'] ?? null;
    $password = $datos['password'] ?? null;
    if (!is_string($email) || !is_string($password)) {
        throw new ErrorApi(401, 'invalid_credentials', 'Correo o contraseña incorrectos.');
    }

    $consulta = obtenerConexion()->prepare(
        'SELECT id, email, alias, password_hash FROM usuarios WHERE email = :email LIMIT 1'
    );
    $consulta->execute(['email' => strtolower(trim($email))]);
    $usuario = $consulta->fetch();

    if (!is_array($usuario) || !password_verify($password, $usuario['password_hash'])) {
        throw new ErrorApi(401, 'invalid_credentials', 'Correo o contraseña incorrectos.');
    }

    $csrf = rotarSesionTrasLogin((int) $usuario['id']);
    responderJson([
        'ok' => true,
        'data' => [
            'user' => [
                'id' => (int) $usuario['id'],
                'email' => $usuario['email'],
                'alias' => $usuario['alias'],
            ],
            'csrfToken' => $csrf,
        ],
    ]);
});

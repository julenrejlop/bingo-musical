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
    $alias = $datos['alias'] ?? null;
    $password = $datos['password'] ?? null;

    if (
        !is_string($email)
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        || strlen($email) > 254
    ) {
        throw new ErrorApi(422, 'invalid_email', 'Introduce un correo válido.');
    }

    if (!is_string($alias) || preg_match('/^.{2,30}$/us', trim($alias)) !== 1) {
        throw new ErrorApi(422, 'invalid_alias', 'El alias debe tener entre 2 y 30 caracteres.');
    }

    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
        throw new ErrorApi(422, 'invalid_password', 'La contraseña debe tener entre 8 y 72 bytes.');
    }

    $conexion = obtenerConexion();
    $consulta = $conexion->prepare(
        'INSERT INTO usuarios (email, alias, password_hash) VALUES (:email, :alias, :password_hash)'
    );

    try {
        $consulta->execute([
            'email' => strtolower(trim($email)),
            'alias' => trim($alias),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $error) {
        if ($error->getCode() === '23000') {
            throw new ErrorApi(422, 'email_in_use', 'Ese correo ya está registrado.');
        }
        throw $error;
    }

    responderJson([
        'ok' => true,
        'data' => [
            'id' => (int) $conexion->lastInsertId(),
            'email' => strtolower(trim($email)),
            'alias' => trim($alias),
        ],
    ], 201);
});

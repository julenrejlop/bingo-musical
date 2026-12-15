CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(254) NOT NULL,
    alias VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partidas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    modo ENUM('simple', 'mix') NOT NULL,
    filtros_json JSON NOT NULL,
    ronda SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    total_sorteo SMALLINT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    estado ENUM('active', 'won', 'abandoned') NOT NULL DEFAULT 'active',
    linea BOOLEAN NOT NULL DEFAULT FALSE,
    request_id CHAR(36) NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT uq_partidas_usuario_request UNIQUE (usuario_id, request_id),
    CONSTRAINT fk_partidas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE,
    CONSTRAINT chk_partidas_total_sorteo CHECK (total_sorteo BETWEEN 9 AND 15),
    INDEX ix_partidas_usuario_historial (usuario_id, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS partida_canciones (
    partida_id BIGINT UNSIGNED NOT NULL,
    origen_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    artist VARCHAR(255) NOT NULL,
    audio_path VARCHAR(255) NULL,
    theme_slug VARCHAR(40) NOT NULL,
    emotion_slug VARCHAR(40) NOT NULL,
    posicion_sorteo TINYINT UNSIGNED NOT NULL,
    posicion_carton TINYINT UNSIGNED NULL,
    marcada BOOLEAN NOT NULL DEFAULT FALSE,
    PRIMARY KEY (partida_id, posicion_sorteo),
    CONSTRAINT uq_partida_cancion_origen UNIQUE (partida_id, origen_id),
    CONSTRAINT uq_partida_posicion_carton UNIQUE (partida_id, posicion_carton),
    CONSTRAINT fk_partida_canciones_partida FOREIGN KEY (partida_id)
        REFERENCES partidas (id) ON DELETE CASCADE,
    CONSTRAINT chk_cancion_posicion_sorteo CHECK (posicion_sorteo BETWEEN 1 AND 15),
    CONSTRAINT chk_cancion_posicion_carton CHECK (
        posicion_carton IS NULL OR posicion_carton BETWEEN 0 AND 8
    ),
    INDEX ix_partida_canciones_origen (origen_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

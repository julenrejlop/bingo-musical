<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/catalogo.php';

function h(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

try {
    $canciones = obtenerCatalogoActual();
} catch (ErrorCatalogo $error) {
    http_response_code(503);
    $canciones = [];
    $errorCatalogo = 'El catálogo no está disponible ahora mismo.';
}

$emociones = [
    'tristeza' => 'Tristeza', 'alegria' => 'Alegría', 'rabia' => 'Rabia',
    'calma' => 'Calma', 'melancolia' => 'Melancolía', 'energia' => 'Energía',
    'esperanza' => 'Esperanza', 'nostalgia' => 'Nostalgia', 'euforia' => 'Euforia',
    'tension' => 'Tensión', 'ternura' => 'Ternura', 'sorpresa' => 'Sorpresa',
];
$temas = [
    'videojuegos' => 'Videojuegos', 'cine' => 'Cine y series', 'anime' => 'Anime',
    'pop' => 'Pop', 'electronica' => 'Electrónica', 'clasicos' => 'Clásicos',
];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Filtra canciones por emoción y tema, crea un cartón y juega al bingo musical.">
    <title>Bingo musical · Interfaz PHP</title>
    <link rel="stylesheet" href="/css/bingo.css">
</head>
<body>
<main class="shell">
    <header class="hero">
        <h1>Interfaz PHP/HTML</h1>
        <p>Esta versión y la aplicación React utilizan las mismas reglas y API PHP.</p>
        <p class="meta-line">Práctica RA4</p>
        <nav aria-label="Versiones de la aplicación">
            <a href="/php/carton.php" aria-current="page">PHP / HTML</a>
            <a href="http://localhost:5174/">React</a>
        </nav>
    </header>

    <section class="panel" id="auth-panel" hidden>
        <h2 id="auth-title">Iniciar sesión</h2>
        <form id="auth-form" class="stack">
            <label id="alias-field" hidden>Alias
                <input name="alias" minlength="2" maxlength="30" autocomplete="nickname">
            </label>
            <label>Correo electrónico
                <input name="email" type="email" autocomplete="email" required>
            </label>
            <label>Contraseña
                <input name="password" type="password" minlength="8" autocomplete="current-password" required>
            </label>
            <button class="button" id="auth-submit">Entrar</button>
        </form>
        <button class="link-button" id="auth-switch" type="button">Crear una cuenta</button>
        <p class="notice" id="auth-message" role="status"></p>
    </section>

    <section class="panel account" id="account-panel" hidden>
        <p>Sesión iniciada como <strong id="account-name"></strong></p>
        <button class="button button-light" id="logout-button" type="button">Cerrar sesión</button>
    </section>

    <section class="panel" id="game-setup" hidden>
        <h2>Preparar partida</h2>
        <form id="selection-form" class="stack">
            <label>Modo
                <select name="mode" id="mode-select">
                    <option value="simple">Una emoción</option>
                    <option value="mix">Mix: dos emociones</option>
                </select>
            </label>
            <label>Emoción
                <select name="emotion" id="emotion-one">
                    <?php foreach ($emociones as $slug => $nombre): ?>
                        <option value="<?= h($slug) ?>" <?= $slug === 'energia' ? 'selected' : '' ?>><?= h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label id="emotion-two-field" hidden>Segunda emoción
                <select name="emotion-two" id="emotion-two">
                    <?php foreach ($emociones as $slug => $nombre): ?>
                        <option value="<?= h($slug) ?>" <?= $slug === 'alegria' ? 'selected' : '' ?>><?= h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <fieldset>
                <legend>Temas (opcional)</legend>
                <div class="choices">
                    <?php foreach ($temas as $slug => $nombre): ?>
                        <label class="choice"><input type="checkbox" name="themes[]" value="<?= h($slug) ?>"> <?= h($nombre) ?></label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <button class="button" id="check-button">Comprobar disponibilidad</button>
        </form>
        <p class="notice" id="selection-message" role="status"></p>
        <button class="button" id="create-button" type="button" hidden>Crear partida</button>
    </section>

    <section class="panel" id="game-panel" hidden aria-live="polite">
        <div class="game-heading">
            <div><h2 id="game-title">Partida</h2><p id="game-status"></p></div>
            <button class="button" id="draw-button" type="button">Empezar sorteo</button>
        </div>
        <div id="current-song" class="current-song" hidden>
            <span>Ha sonado</span><strong id="current-title"></strong><span id="current-artist"></span>
            <audio id="current-audio" controls preload="none" hidden></audio>
        </div>
        <p class="notice success" id="line-message" hidden>¡Línea!</p>
        <p class="notice success" id="bingo-message" hidden>¡Bingo!</p>
        <div class="card-grid" id="card-grid" aria-label="Cartón 3 por 3"></div>
    </section>

    <section class="panel" id="history-panel" hidden>
        <h2>Historial reciente</h2>
        <ul class="history-list" id="history-list"></ul>
        <p id="history-empty">Aún no hay partidas guardadas.</p>
    </section>

    <section class="panel">
        <h2>Catálogo</h2>
        <?php if (isset($errorCatalogo)): ?>
            <p class="notice error" role="alert"><?= h($errorCatalogo) ?></p>
        <?php else: ?>
            <p><?= count($canciones) ?> canciones activas recibidas desde PHP.</p>
            <?php if (count($canciones) < 30): ?>
                <p class="notice warning">Catálogo incompleto: la API devuelve <?= count($canciones) ?> canciones activas; faltan <?= 30 - count($canciones) ?>. Recarga la página y, si usas Supabase, ejecuta la semilla actualizada.</p>
            <?php else: ?>
                <p class="notice success">Catálogo completo: <?= count($canciones) ?> canciones activas.</p>
            <?php endif; ?>
            <ul class="song-list">
                <?php foreach ($canciones as $cancion): ?>
                    <li><strong><?= h($cancion['title']) ?></strong> — <?= h($cancion['artist']) ?>
                        <?php if (is_string($cancion['audio_path'] ?? null)): ?>
                            <audio controls preload="none" src="<?= h($cancion['audio_path']) ?>">Tu navegador no admite audio.</audio>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <p class="notice error" id="global-error" role="alert" hidden></p>
</main>
<script src="/js/bingo-php.js" defer></script>
</body>
</html>

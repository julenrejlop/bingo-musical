(() => {
  const $ = (selector) => document.querySelector(selector);
  const authPanel = $('#auth-panel');
  const accountPanel = $('#account-panel');
  const setupPanel = $('#game-setup');
  const historyPanel = $('#history-panel');
  let csrfToken = '';
  let user = null;
  let game = null;
  let authMode = 'login';

  async function api(path, options = {}) {
    const headers = new Headers(options.headers || {});
    if (options.body && !headers.has('Content-Type')) headers.set('Content-Type', 'application/json');
    if (csrfToken && options.method && options.method !== 'GET') headers.set('X-CSRF-Token', csrfToken);
    const response = await fetch(path, { ...options, headers, credentials: 'same-origin' });
    let result;
    try { result = await response.json(); } catch { throw new Error('El servidor no devolvió JSON válido.'); }
    if (!response.ok || result.ok !== true) throw new Error(result.error?.message || `Error HTTP ${response.status}`);
    return result.data;
  }

  function showError(message) {
    const el = $('#global-error');
    el.textContent = message;
    el.hidden = false;
  }

  function clearError() {
    $('#global-error').hidden = true;
    $('#global-error').textContent = '';
  }

  function updateAuthView() {
    authPanel.hidden = Boolean(user);
    accountPanel.hidden = !user;
    setupPanel.hidden = !user;
    historyPanel.hidden = !user;
    if (user) $('#account-name').textContent = user.alias;
  }

  async function loadHistory() {
    const items = await api('/api/historial.php');
    const list = $('#history-list');
    list.replaceChildren();
    $('#history-empty').hidden = items.length > 0;
    for (const item of items) {
      const li = document.createElement('li');
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'history-button';
      button.textContent = `Partida #${item.id} · ${item.mode} · ${item.status} · ronda ${item.round}/${item.drawTotal}`;
      button.addEventListener('click', () => loadGame(item.id));
      li.append(button);
      list.append(li);
    }
  }

  function renderGame(data) {
    game = data;
    $('#game-panel').hidden = false;
    $('#game-title').textContent = `Partida #${data.id}`;
    $('#game-status').textContent = `Estado: ${data.status} · Ronda ${data.round}/${data.drawTotal}`;
    $('#line-message').hidden = !data.line;
    $('#bingo-message').hidden = data.status !== 'won';
    const drawButton = $('#draw-button');
    drawButton.disabled = data.status !== 'active' || data.round >= data.drawTotal;
    drawButton.textContent = data.round === 0 ? 'Empezar sorteo' : 'Siguiente canción';

    const current = data.currentSong;
    const currentPanel = $('#current-song');
    currentPanel.hidden = !current;
    if (current) {
      $('#current-title').textContent = current.title;
      $('#current-artist').textContent = current.artist;
      const audio = $('#current-audio');
      audio.hidden = !current.audio_path;
      if (current.audio_path && audio.getAttribute('src') !== current.audio_path) {
        audio.pause();
        audio.src = current.audio_path;
        audio.load();
      }
    }

    const grid = $('#card-grid');
    grid.replaceChildren();
    for (const song of data.card) {
      const position = song.posicion_carton;
      const marked = data.marked.includes(position);
      const drawn = song.posicion_sorteo <= data.round;
      const cell = document.createElement('button');
      cell.type = 'button';
      cell.className = `card-cell${marked ? ' marked' : ''}`;
      cell.disabled = !drawn || marked || data.status !== 'active';
      cell.setAttribute('aria-label', `${song.title}, ${song.artist}${marked ? ', marcada' : drawn ? ', ya sorteada' : ', pendiente'}`);
      const title = document.createElement('strong');
      title.textContent = song.title;
      const artist = document.createElement('span');
      artist.textContent = song.artist;
      const state = document.createElement('small');
      state.textContent = marked ? 'Marcada' : drawn ? 'Ya ha salido · pulsa para marcar' : 'Pendiente';
      cell.append(title, artist, state);
      cell.addEventListener('click', () => markCell(position));
      grid.append(cell);
    }
  }

  async function loadGame(id) {
    clearError();
    try { renderGame(await api(`/api/partida.php?id=${encodeURIComponent(id)}`)); }
    catch (error) { showError(error.message); }
  }

  async function submitAuth(event) {
    event.preventDefault();
    clearError();
    const data = Object.fromEntries(new FormData(event.currentTarget).entries());
    const endpoint = authMode === 'login' ? '/api/login.php' : '/api/register.php';
    try {
      const result = await api(endpoint, { method: 'POST', body: JSON.stringify(data) });
      if (authMode === 'register') {
        authMode = 'login';
        $('#auth-title').textContent = 'Iniciar sesión';
        $('#auth-submit').textContent = 'Entrar';
        $('#alias-field').hidden = true;
        $('#auth-switch').textContent = 'Crear una cuenta';
        $('#auth-message').textContent = 'Cuenta creada. Ahora inicia sesión.';
        event.currentTarget.reset();
        return;
      }
      user = result.user;
      csrfToken = result.csrfToken;
      $('#auth-message').textContent = '';
      updateAuthView();
      await loadHistory();
    } catch (error) { showError(error.message); }
  }

  $('#auth-form').addEventListener('submit', submitAuth);
  $('#auth-switch').addEventListener('click', () => {
    authMode = authMode === 'login' ? 'register' : 'login';
    const registering = authMode === 'register';
    $('#auth-title').textContent = registering ? 'Crear cuenta' : 'Iniciar sesión';
    $('#auth-submit').textContent = registering ? 'Registrarme' : 'Entrar';
    $('#alias-field').hidden = !registering;
    $('#auth-form [name="alias"]').required = registering;
    $('#auth-form [name="password"]').autocomplete = registering ? 'new-password' : 'current-password';
    $('#auth-switch').textContent = registering ? 'Ya tengo cuenta' : 'Crear una cuenta';
  });

  $('#logout-button').addEventListener('click', async () => {
    clearError();
    try {
      await api('/api/logout.php', { method: 'POST', body: '{}' });
      const session = await api('/api/session.php');
      user = null; game = null; csrfToken = session.csrfToken;
      $('#game-panel').hidden = true;
      updateAuthView();
    } catch (error) { showError(error.message); }
  });

  $('#mode-select').addEventListener('change', (event) => {
    $('#emotion-two-field').hidden = event.currentTarget.value !== 'mix';
    $('#create-button').hidden = true;
    $('#selection-message').textContent = '';
  });
  $('#selection-form').addEventListener('change', () => {
    $('#create-button').hidden = true;
    $('#selection-message').textContent = '';
  });

  $('#selection-form').addEventListener('submit', async (event) => {
    event.preventDefault(); clearError();
    const form = new FormData(event.currentTarget);
    const selection = {
      mode: form.get('mode'),
      themes: form.getAll('themes[]'),
    };
    if (selection.mode === 'simple') selection.emotion = form.get('emotion');
    else selection.emotions = [form.get('emotion'), form.get('emotion-two')];
    try {
      const result = await api('/api/disponibilidad.php', { method: 'POST', body: JSON.stringify(selection) });
      $('#selection-message').textContent = result.available
        ? `Hay ${result.eligible_count} canciones elegibles.`
        : `Solo hay ${result.eligible_count}; se necesitan ${result.required_count}.`;
      $('#selection-message').className = `notice ${result.available ? 'success' : 'warning'}`;
      $('#create-button').hidden = !result.available;
      $('#create-button').dataset.selection = JSON.stringify(selection);
    } catch (error) { showError(error.message); }
  });

  $('#create-button').addEventListener('click', async () => {
    clearError();
    try {
      const selection = JSON.parse($('#create-button').dataset.selection);
      const result = await api('/api/partidas.php', {
        method: 'POST', body: JSON.stringify({ ...selection, requestId: crypto.randomUUID() }),
      });
      renderGame(result);
      await loadHistory();
      $('#game-panel').scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (error) { showError(error.message); }
  });

  $('#draw-button').addEventListener('click', async () => {
    if (!game) return;
    clearError();
    try {
      const result = await api('/api/sortear.php', {
        method: 'POST', body: JSON.stringify({ gameId: game.id, version: game.version }),
      });
      renderGame(result.game);
      await loadHistory();
    } catch (error) { showError(error.message); }
  });

  async function markCell(position) {
    if (!game) return;
    clearError();
    try {
      const result = await api('/api/marcar.php', {
        method: 'POST', body: JSON.stringify({ gameId: game.id, position, version: game.version }),
      });
      renderGame(result);
      await loadHistory();
    } catch (error) { showError(error.message); }
  }

  async function start() {
    try {
      const session = await api('/api/session.php');
      csrfToken = session.csrfToken;
      user = session.user;
      updateAuthView();
      if (user) await loadHistory();
    } catch (error) { showError(error.message); }
  }
  start();
})();

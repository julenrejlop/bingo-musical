import { useEffect, useState } from 'react';
import SelectorEmocion from './components/SelectorEmocion';
import { api } from './lib/api';
import './App.css';

function App() {
  const [canciones, setCanciones] = useState([]);
  const [cargando, setCargando] = useState(true);
  const [errorCatalogo, setErrorCatalogo] = useState('');
  const [usuario, setUsuario] = useState(null);
  const [csrfToken, setCsrfToken] = useState('');
  const [modoAuth, setModoAuth] = useState('login');
  const [errorAuth, setErrorAuth] = useState('');
  const [mensaje, setMensaje] = useState('');
  const [validando, setValidando] = useState(false);
  const [errorSeleccion, setErrorSeleccion] = useState('');
  const [mensajeSeleccion, setMensajeSeleccion] = useState('');
  const [seleccion, setSeleccion] = useState(null);
  const [disponible, setDisponible] = useState(false);
  const [partida, setPartida] = useState(null);
  const [historial, setHistorial] = useState([]);
  const [errorPartida, setErrorPartida] = useState('');
  const [ocupado, setOcupado] = useState(false);

  useEffect(() => {
    async function iniciar() {
      try {
        const [catalogo, sesion] = await Promise.all([
          api('/api/catalogo.php'),
          api('/api/session.php'),
        ]);
        setCanciones(catalogo);
        setUsuario(sesion.user);
        setCsrfToken(sesion.csrfToken);
        if (sesion.user) {
          const juegos = await api('/api/historial.php');
          setHistorial(juegos);
        }
      } catch (error) {
        setErrorCatalogo(error instanceof Error ? error.message : 'No se pudo iniciar la aplicación.');
      } finally {
        setCargando(false);
      }
    }
    iniciar();
  }, []);

  async function enviarAuth(evento) {
    evento.preventDefault();
    setErrorAuth('');
    setMensaje('');
    const formulario = new FormData(evento.currentTarget);
    const datos = {
      email: formulario.get('email'),
      password: formulario.get('password'),
    };
    if (modoAuth === 'register') datos.alias = formulario.get('alias');
    try {
      if (modoAuth === 'register') {
        await api('/api/register.php', {
          method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: JSON.stringify(datos),
        });
        setModoAuth('login');
        setMensaje('Cuenta creada. Ya puedes iniciar sesión.');
        return;
      }
      const resultado = await api('/api/login.php', {
        method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: JSON.stringify(datos),
      });
      setUsuario(resultado.user);
      setCsrfToken(resultado.csrfToken);
      setMensaje(`Bienvenido, ${resultado.user.alias}.`);
      setHistorial(await api('/api/historial.php'));
    } catch (error) {
      setErrorAuth(error instanceof Error ? error.message : 'No se pudo completar la operación.');
    }
  }

  async function cerrarSesion() {
    try {
      await api('/api/logout.php', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, body: '{}' });
      const sesion = await api('/api/session.php');
      setUsuario(null);
      setCsrfToken(sesion.csrfToken);
      setPartida(null);
      setHistorial([]);
    } catch (error) {
      setErrorAuth(error instanceof Error ? error.message : 'No se pudo cerrar sesión.');
    }
  }

  async function validarSeleccion(datos) {
    setValidando(true);
    setErrorSeleccion('');
    setMensajeSeleccion('');
    setDisponible(false);
    setSeleccion(datos);
    try {
      const resultado = await api('/api/disponibilidad.php', { method: 'POST', body: JSON.stringify(datos) });
      setDisponible(resultado.available);
      setMensajeSeleccion(resultado.available
        ? `Hay ${resultado.eligible_count} canciones elegibles para crear el cartón.`
        : `Hay ${resultado.eligible_count} canciones elegibles; hacen falta ${resultado.required_count}.`);
    } catch (error) {
      setErrorSeleccion(error instanceof Error ? error.message : 'No se pudo validar la selección.');
    } finally {
      setValidando(false);
    }
  }

  async function crearPartida(datos = seleccion) {
    if (!usuario || !datos) return;
    setOcupado(true);
    setErrorPartida('');
    try {
      const nueva = await api('/api/partidas.php', {
        method: 'POST', headers: { 'X-CSRF-Token': csrfToken },
        body: JSON.stringify({ ...datos, requestId: crypto.randomUUID() }),
      });
      setPartida(nueva);
      setHistorial(await api('/api/historial.php'));
    } catch (error) {
      setErrorPartida(error instanceof Error ? error.message : 'No se pudo crear la partida.');
    } finally {
      setOcupado(false);
    }
  }

  async function sortear() {
    if (!partida) return;
    setOcupado(true); setErrorPartida('');
    try {
      const resultado = await api('/api/sortear.php', {
        method: 'POST', headers: { 'X-CSRF-Token': csrfToken },
        body: JSON.stringify({ gameId: partida.id, version: partida.version }),
      });
      setPartida(resultado.game);
      setHistorial(await api('/api/historial.php'));
    } catch (error) {
      setErrorPartida(error instanceof Error ? error.message : 'No se pudo avanzar el sorteo.');
    } finally { setOcupado(false); }
  }

  async function marcar(position) {
    if (!partida) return;
    setOcupado(true); setErrorPartida('');
    try {
      const actualizada = await api('/api/marcar.php', {
        method: 'POST', headers: { 'X-CSRF-Token': csrfToken },
        body: JSON.stringify({ gameId: partida.id, position, version: partida.version }),
      });
      setPartida(actualizada);
      setHistorial(await api('/api/historial.php'));
    } catch (error) {
      setErrorPartida(error instanceof Error ? error.message : 'No se pudo marcar la casilla.');
    } finally { setOcupado(false); }
  }

  async function recuperarPartida(id) {
    try {
      setErrorPartida('');
      setPartida(await api(`/api/partida.php?id=${encodeURIComponent(id)}`));
    } catch (error) {
      setErrorPartida(error instanceof Error ? error.message : 'No se pudo recuperar la partida.');
    }
  }

  if (cargando) return <p className="page-message" role="status">Cargando aplicación…</p>;
  if (errorCatalogo) return <main className="app-shell"><h1>Bingo musical</h1><p className="notice notice-error" role="alert">{errorCatalogo}</p></main>;

  const cancionActual = partida?.currentSong;
  return (
    <main className="app-shell">
      <header className="page-header">
        <h1>Tu bingo musical</h1>
        <p>El servidor valida las reglas y guarda las partidas de tu cuenta.</p>
        <p className="meta-line">Práctica RA4</p>
      </header>

      {usuario ? (
        <section className="panel account-bar">
          <span>Sesión iniciada como <strong>{usuario.alias}</strong></span>
          <button type="button" className="text-button" onClick={cerrarSesion}>Cerrar sesión</button>
        </section>
      ) : (
        <section className="panel" aria-labelledby="auth-title">
          <h2 id="auth-title">{modoAuth === 'login' ? 'Iniciar sesión' : 'Crear cuenta'}</h2>
          <form className="auth-form" onSubmit={enviarAuth}>
            {modoAuth === 'register' && <label>Alias<input name="alias" minLength="2" maxLength="30" required /></label>}
            <label>Correo electrónico<input name="email" type="email" autoComplete="email" required /></label>
            <label>Contraseña<input name="password" type="password" minLength="8" autoComplete={modoAuth === 'login' ? 'current-password' : 'new-password'} required /></label>
            <button className="primary-button" type="submit">{modoAuth === 'login' ? 'Entrar' : 'Registrarme'}</button>
          </form>
          <button className="text-button" type="button" onClick={() => { setModoAuth(modoAuth === 'login' ? 'register' : 'login'); setErrorAuth(''); }}>
            {modoAuth === 'login' ? '¿No tienes cuenta? Regístrate' : 'Ya tengo cuenta'}
          </button>
          {errorAuth && <p className="notice notice-error" role="alert">{errorAuth}</p>}
          {mensaje && <p className="notice notice-success" role="status">{mensaje}</p>}
        </section>
      )}

      {usuario && (
        <>
          {mensaje && <p className="notice notice-success" role="status">{mensaje}</p>}
          <section className="panel" aria-labelledby="selector-title">
            <h2 id="selector-title">Preparar partida</h2>
            <p className="panel-description">Elige una emoción o combina dos en modo mix. Los temas son opcionales.</p>
            <SelectorEmocion onValidar={validarSeleccion} onCrearPartida={crearPartida}
              validando={validando || ocupado} error={errorSeleccion} mensaje={mensajeSeleccion} disponible={disponible} />
            {errorPartida && <p className="notice notice-error" role="alert">{errorPartida}</p>}
          </section>

          {partida && (
            <section className="panel game-panel" aria-labelledby="game-title">
              <div className="section-heading">
                <div><h2 id="game-title">Partida #{partida.id}</h2><p>Estado: {partida.status} · Ronda {partida.round}/{partida.drawTotal}</p></div>
                <button className="primary-button" type="button" onClick={sortear} disabled={ocupado || partida.status !== 'active' || partida.round >= partida.drawTotal}>
                  {partida.round === 0 ? 'Empezar sorteo' : 'Siguiente canción'}
                </button>
              </div>
              {cancionActual && <div className="current-song"><span>Ha sonado</span><strong>{cancionActual.title}</strong><span>{cancionActual.artist}</span>
                {cancionActual.audio_path && <audio controls preload="none" src={cancionActual.audio_path}>Tu navegador no admite audio.</audio>}
              </div>}
              {partida.line && <p className="notice notice-success" role="status">¡Línea!</p>}
              {partida.status === 'won' && <p className="notice notice-success" role="status">¡Bingo! Has completado el cartón.</p>}
              <div className="bingo-card" aria-label="Cartón de bingo">
                {partida.card.map((song) => {
                  const position = song.posicion_carton;
                  const marked = partida.marked.includes(position);
                  const drawn = song.posicion_sorteo <= partida.round;
                  return <button key={position} type="button" className={`bingo-cell ${marked ? 'is-marked' : ''}`}
                    disabled={!drawn || marked || ocupado || partida.status !== 'active'} onClick={() => marcar(position)}
                    aria-label={`${song.title}, ${song.artist}${marked ? ', marcada' : drawn ? ', ya sorteada' : ', pendiente'}`}>
                    <span>{song.title}</span><small>{song.artist}</small>{marked && <b>Marcada</b>}
                  </button>;
                })}
              </div>
            </section>
          )}

          <section className="panel" aria-labelledby="history-title">
            <h2 id="history-title">Historial reciente</h2>
            {historial.length === 0 ? <p>Aún no hay partidas guardadas.</p> : <ul className="history-list">
              {historial.map((item) => <li key={item.id}><button type="button" className="history-button" onClick={() => recuperarPartida(item.id)}>
                <strong>Partida #{item.id}</strong><span>{item.mode} · {item.status} · ronda {item.round}/{item.drawTotal}</span>
              </button></li>)}
            </ul>}
          </section>
        </>
      )}

      <section className="catalog-section" aria-labelledby="catalog-title">
        <div className="section-heading"><div><h2 id="catalog-title">Catálogo disponible</h2><p>{canciones.length} canciones recibidas desde PHP.</p>
          {canciones.length < 30
            ? <p className="notice notice-warning" role="status">Catálogo incompleto: la API devuelve {canciones.length} canciones activas; faltan {30 - canciones.length}. Recarga la página y, si usas Supabase, ejecuta la semilla actualizada.</p>
            : <p className="notice notice-success" role="status">Catálogo completo: {canciones.length} canciones activas.</p>}
        </div></div>
        <ul className="song-grid">{canciones.map((cancion) => <li className="song-card" key={cancion.id}>
          <span className="song-number">{String(cancion.id).padStart(2, '0')}</span><strong>{cancion.title}</strong><span className="song-artist">{cancion.artist}</span>
        </li>)}</ul>
      </section>
    </main>
  );
}

export default App;

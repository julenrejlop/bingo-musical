import { useState } from 'react';

const emociones = [
  { slug: 'tristeza', nombre: 'Tristeza' },
  { slug: 'alegria', nombre: 'Alegría' },
  { slug: 'rabia', nombre: 'Rabia' },
  { slug: 'calma', nombre: 'Calma' },
  { slug: 'melancolia', nombre: 'Melancolía' },
  { slug: 'energia', nombre: 'Energía' },
  { slug: 'esperanza', nombre: 'Esperanza' },
  { slug: 'nostalgia', nombre: 'Nostalgia' },
  { slug: 'euforia', nombre: 'Euforia' },
  { slug: 'tension', nombre: 'Tensión' },
  { slug: 'ternura', nombre: 'Ternura' },
  { slug: 'sorpresa', nombre: 'Sorpresa' },
];

const temas = [
  { slug: 'videojuegos', nombre: 'Videojuegos' },
  { slug: 'cine', nombre: 'Cine y series' },
  { slug: 'anime', nombre: 'Anime' },
  { slug: 'pop', nombre: 'Pop' },
  { slug: 'electronica', nombre: 'Electrónica' },
  { slug: 'clasicos', nombre: 'Clásicos' },
];

function SelectorEmocion({ onValidar, validando, error, mensaje, disponible, onCrearPartida }) {
  const [modo, setModo] = useState('simple');
  const [emocionesElegidas, setEmocionesElegidas] = useState(['energia', 'alegria']);
  const [temasElegidos, setTemasElegidos] = useState([]);

  function alternarTema(slug) {
    setTemasElegidos((actuales) =>
      actuales.includes(slug)
        ? actuales.filter((tema) => tema !== slug)
        : [...actuales, slug],
    );
  }

  function enviarFormulario(evento) {
    evento.preventDefault();
    const seleccion = modo === 'simple'
      ? { mode: modo, emotion: emocionesElegidas[0], themes: temasElegidos }
      : { mode: modo, emotions: emocionesElegidas, themes: temasElegidos };
    onValidar(seleccion);
  }

  function cambiarModo(nuevoModo) {
    setModo(nuevoModo);
    setEmocionesElegidas((actuales) => nuevoModo === 'simple'
      ? [actuales[0] ?? 'energia']
      : [actuales[0] ?? 'energia', actuales[1] ?? 'alegria']);
  }

  function cambiarEmocion(indice, valor) {
    setEmocionesElegidas((actuales) => actuales.map((actual, i) => i === indice ? valor : actual));
  }

  function seleccionActual() {
    return modo === 'simple'
      ? { mode: modo, emotion: emocionesElegidas[0], themes: temasElegidos }
      : { mode: modo, emotions: emocionesElegidas, themes: temasElegidos };
  }

  return (
    <form className="selector-form" onSubmit={enviarFormulario}>
      <div className="form-field">
        <label htmlFor="mode">Modo de juego</label>
        <select id="mode" value={modo} onChange={(evento) => cambiarModo(evento.target.value)}>
          <option value="simple">Una emoción</option>
          <option value="mix">Mix: dos emociones</option>
        </select>
      </div>

      {(modo === 'simple' ? [0] : [0, 1]).map((indice) => (
        <div className="form-field" key={indice}>
          <label htmlFor={`emotion-${indice}`}>{modo === 'mix' ? `Emoción ${indice + 1}` : 'Emoción'}</label>
          <select id={`emotion-${indice}`} value={emocionesElegidas[indice]}
            onChange={(evento) => cambiarEmocion(indice, evento.target.value)}>
            {emociones.map((opcion) => <option key={opcion.slug} value={opcion.slug}>{opcion.nombre}</option>)}
          </select>
        </div>
      ))}

      <fieldset className="theme-fieldset">
        <legend>Temas (opcional)</legend>
        <div className="theme-options">
          {temas.map((tema) => (
            <label className="theme-option" key={tema.slug}>
              <input
                type="checkbox"
                checked={temasElegidos.includes(tema.slug)}
                onChange={() => alternarTema(tema.slug)}
              />
              <span>{tema.nombre}</span>
            </label>
          ))}
        </div>
      </fieldset>

      <button className="primary-button" type="submit" disabled={validando}>
        {validando ? 'Validando…' : 'Validar selección con PHP'}
      </button>

      {error && (
        <p className="notice notice-error" role="alert">
          {error}
        </p>
      )}
      {mensaje && (
        <p
          className={`notice ${disponible ? 'notice-success' : 'notice-warning'}`}
          role="status"
        >
          {mensaje}
        </p>
      )}
      {disponible && onCrearPartida && (
        <button className="primary-button secondary-button" type="button"
          disabled={validando} onClick={() => onCrearPartida(seleccionActual())}>
          Crear partida
        </button>
      )}
    </form>
  );
}

export default SelectorEmocion;

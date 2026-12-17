import { useEffect, useMemo, useRef, useState } from 'react';
import { EMOCIONES, TEMAS } from './lib/opciones.js';
import { reproducirCancion } from './lib/audio.js';
import Carton from './components/Carton.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';

async function llamadaApi(ruta, metodo = 'GET', cuerpo = null, csrf = '') {
  const cabeceras = { Accept: 'application/json' };
  if (cuerpo !== null) {
    cabeceras['Content-Type'] = 'application/json';
    cabeceras['X-CSRF-Token'] = csrf;
  }
  const respuesta = await fetch(ruta, {
    method: metodo,
    headers: cabeceras,
    credentials: 'same-origin',
    body: cuerpo === null ? undefined : JSON.stringify(cuerpo),
  });
  let resultado;
  try {
    resultado = await respuesta.json();
  } catch {
    throw new Error('El servidor devolvió una respuesta no válida.');
  }
  if (!respuesta.ok || resultado.ok !== true) {
    const error = new Error(resultado.error?.message || 'No se pudo completar la solicitud.');
    error.code = resultado.error?.code;
    error.status = respuesta.status;
    throw error;
  }
  return resultado.data;
}

function crearRequestId() {
  if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
  const bytes = new Uint8Array(16);
  globalThis.crypto.getRandomValues(bytes);
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = [...bytes].map((valor) => valor.toString(16).padStart(2, '0')).join('');
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

function App() {
  const [usuario, setUsuario] = useState(null);
  const [csrf, setCsrf] = useState('');
  const [catalogo, setCatalogo] = useState([]);
  const [cargandoCatalogo, setCargandoCatalogo] = useState(true);
  const [modo, setModo] = useState('simple');
  const [temasElegidos, setTemasElegidos] = useState([]);
  const [emocionesElegidas, setEmocionesElegidas] = useState(['calma']);
  const [totalCanciones, setTotalCanciones] = useState(9);
  const [disponibilidad, setDisponibilidad] = useState(null);
  const [partida, setPartida] = useState(null);
  const [historial, setHistorial] = useState([]);
  const [authModo, setAuthModo] = useState('login');
  const [datosAuth, setDatosAuth] = useState({ alias: '', email: '', password: '' });
  const [aviso, setAviso] = useState('');
  const [resultadoDialogo, setResultadoDialogo] = useState(null);
  const [sonando, setSonando] = useState(false);
  const [ocupado, setOcupado] = useState(false);
  const detenerAudio = useRef(null);

  const emocionesKey = emocionesElegidas.join(',');
  const temasKey = temasElegidos.join(',');
  const cancionesDisponibles = useMemo(() => catalogo.filter((cancion) => (
    (temasElegidos.length === 0 || temasElegidos.includes(cancion.theme_slug))
    && emocionesElegidas.includes(cancion.emotion_slug)
  )), [catalogo, emocionesKey, temasKey]);
  const bingo = partida?.estado === 'won';
  const sorteoTerminado = Boolean(partida && partida.ronda >= partida.total_sorteo);
  const partidaCerrada = ['won', 'abandoned'].includes(partida?.estado);
  const disponibilidadCoincide = Boolean(
    disponibilidad
    && disponibilidad.modo === modo
    && disponibilidad.total_sorteo === totalCanciones
    && disponibilidad.emociones.join(',') === emocionesKey
    && disponibilidad.temas.join(',') === temasKey
  );
  const puedeCrear = Boolean(
    usuario
    && disponibilidadCoincide
    && disponibilidad.disponible
    && !ocupado
    && !cargandoCatalogo
  );
  const cancionActual = partida?.cancion_actual;

  useEffect(() => {
    let vigente = true;
    llamadaApi('/api/session.php')
      .then((sesion) => {
        if (!vigente) return;
        setUsuario(sesion.usuario);
        setCsrf(sesion.csrf_token);
      })
      .catch((error) => {
        if (vigente) setAviso(error.message);
      });
    llamadaApi('/api/catalogo.php')
      .then((canciones) => {
        if (vigente) setCatalogo(canciones);
      })
      .catch((error) => {
        if (vigente) setAviso(error.message);
      })
      .finally(() => {
        if (vigente) setCargandoCatalogo(false);
      });
    return () => {
      vigente = false;
      detenerAudio.current?.();
    };
  }, []);

  useEffect(() => {
    if (!csrf || emocionesElegidas.length !== (modo === 'simple' ? 1 : 2)) {
      setDisponibilidad(null);
      return undefined;
    }

    let vigente = true;
    setDisponibilidad(null);
    const temporizador = window.setTimeout(() => {
      llamadaApi('/api/disponibilidad.php', 'POST', {
        modo,
        emociones: emocionesElegidas,
        temas: temasElegidos,
        total_sorteo: totalCanciones,
      }, csrf)
        .then((resultado) => {
          if (vigente) setDisponibilidad(resultado);
        })
        .catch((error) => {
          if (vigente) setAviso(error.message);
        });
    }, 120);
    return () => {
      vigente = false;
      window.clearTimeout(temporizador);
    };
  }, [csrf, modo, emocionesKey, temasKey, totalCanciones]);

  useEffect(() => {
    if (!usuario || !csrf) {
      setHistorial([]);
      return undefined;
    }
    let vigente = true;
    llamadaApi('/api/partidas/listar.php')
      .then((partidas) => {
        if (vigente) setHistorial(partidas);
      })
      .catch((error) => {
        if (vigente) setAviso(error.message);
      });
    return () => {
      vigente = false;
    };
  }, [usuario, csrf, partida?.version]);

  function alternarTema(id) {
    setTemasElegidos((actuales) => (
      actuales.includes(id) ? actuales.filter((tema) => tema !== id) : [...actuales, id]
    ));
  }

  function alternarEmocion(id) {
    if (modo === 'mix' && !emocionesElegidas.includes(id) && emocionesElegidas.length >= 2) {
      setAviso('En modo mix elige exactamente dos emociones.');
      return;
    }
    setEmocionesElegidas((actuales) => {
      if (modo === 'simple') return [id];
      if (actuales.includes(id)) {
        return actuales.filter((emocion) => emocion !== id);
      }
      return [...actuales, id];
    });
    setAviso('');
  }

  function cambiarModo(nuevoModo) {
    setModo(nuevoModo);
    setEmocionesElegidas((actuales) => {
      if (nuevoModo === 'simple') return [actuales[0] || 'calma'];
      if (actuales.length === 2) return actuales;
      const primera = actuales[0] || 'calma';
      const segunda = EMOCIONES.find((emocion) => emocion.id !== primera)?.id;
      return segunda ? [primera, segunda] : [primera];
    });
    setAviso('');
  }

  async function autenticar(evento) {
    evento.preventDefault();
    setOcupado(true);
    try {
      const ruta = authModo === 'register' ? '/api/register.php' : '/api/login.php';
      const sesion = await llamadaApi(ruta, 'POST', datosAuth, csrf);
      setUsuario(sesion.usuario);
      setCsrf(sesion.csrf_token);
      setDatosAuth({ alias: '', email: '', password: '' });
      setAviso(`Hola, ${sesion.usuario.alias}. Ya puedes crear una partida.`);
    } catch (error) {
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function cerrarSesion() {
    setOcupado(true);
    try {
      await llamadaApi('/api/logout.php', 'POST', {}, csrf);
      detenerAudio.current?.();
      detenerAudio.current = null;
      setSonando(false);
      setPartida(null);
      setUsuario(null);
      setCsrf('');
      setAviso('Has cerrado la sesión.');
    } catch (error) {
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function empezarPartida() {
    if (!usuario) {
      setAviso('Inicia sesión o crea una cuenta antes de empezar.');
      document.getElementById('cuenta')?.scrollIntoView({ behavior: 'smooth' });
      return;
    }
    setOcupado(true);
    try {
      detenerAudio.current?.();
      detenerAudio.current = null;
      setSonando(false);
      const nuevaPartida = await llamadaApi('/api/partidas/crear.php', 'POST', {
        modo,
        emociones: emocionesElegidas,
        temas: temasElegidos,
        total_sorteo: totalCanciones,
        request_id: crearRequestId(),
      }, csrf);
      setPartida(nuevaPartida);
      setAviso('');
    } catch (error) {
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function recargarPartida(id) {
    const actualizada = await llamadaApi(`/api/partidas/leer.php?id=${encodeURIComponent(id)}`);
    setPartida(actualizada);
    return actualizada;
  }

  async function avanzarSorteo() {
    if (!partida || sorteoTerminado || ocupado || partidaCerrada) return;
    setOcupado(true);
    try {
      const actualizada = await llamadaApi('/api/partidas/avanzar.php', 'POST', {
        id: partida.id,
        version: partida.version,
      }, csrf);
      detenerAudio.current?.();
      detenerAudio.current = null;
      setSonando(false);
      setPartida(actualizada);
      setAviso('');
    } catch (error) {
      if (error.code === 'stale_version') {
        try {
          await recargarPartida(partida.id);
        } catch (errorLectura) {
          setAviso(errorLectura.message);
          setOcupado(false);
          return;
        }
      }
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function reproducirActual() {
    if (!partida || partidaCerrada || ocupado || sonando) return;
    setOcupado(true);
    try {
      let actualizada = partida;
      if (!cancionActual) {
        if (sorteoTerminado) return;
        actualizada = await llamadaApi('/api/partidas/avanzar.php', 'POST', {
          id: partida.id,
          version: partida.version,
        }, csrf);
        setPartida(actualizada);
      }
      const cancion = actualizada.cancion_actual;
      if (!cancion) {
        setAviso('No hay más canciones en este sorteo.');
        return;
      }
      setAviso('');
      const detener = reproducirCancion(
        cancion,
        () => {
          detenerAudio.current = null;
          setSonando(false);
        },
        (error) => {
          detenerAudio.current = null;
          setSonando(false);
          setAviso(error.message);
        },
      );
      detenerAudio.current = detener;
      setSonando(true);
    } catch (error) {
      if (error.code === 'stale_version') {
        try {
          await recargarPartida(partida.id);
        } catch (errorLectura) {
          setAviso(errorLectura.message);
          setOcupado(false);
          return;
        }
      }
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function marcarCasilla(posicion) {
    if (!partida || ocupado || partidaCerrada) return;
    setOcupado(true);
    try {
      const actualizada = await llamadaApi('/api/partidas/marcar.php', 'POST', {
        id: partida.id,
        version: partida.version,
        posicion,
      }, csrf);
      setPartida(actualizada);
      if (actualizada.estado === 'won') {
        setResultadoDialogo('bingo');
      } else if (actualizada.linea && !partida.linea) {
        setResultadoDialogo('linea');
      }
      setAviso('');
    } catch (error) {
      if (error.code === 'stale_version') {
        try {
          await recargarPartida(partida.id);
        } catch (errorLectura) {
          setAviso(errorLectura.message);
          setOcupado(false);
          return;
        }
      }
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function salirPartida() {
    if (!partida || ocupado) return;
    setOcupado(true);
    detenerAudio.current?.();
    detenerAudio.current = null;
    setSonando(false);
    try {
      const actualizada = await llamadaApi('/api/partidas/abandonar.php', 'POST', {
        id: partida.id,
        version: partida.version,
      }, csrf);
      setPartida(actualizada);
      setAviso('Partida guardada como abandonada.');
    } catch (error) {
      if (error.code === 'stale_version') {
        try {
          await recargarPartida(partida.id);
        } catch (errorLectura) {
          setAviso(errorLectura.message);
          setOcupado(false);
          return;
        }
      }
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  async function abrirPartida(id) {
    setOcupado(true);
    try {
      detenerAudio.current?.();
      detenerAudio.current = null;
      setSonando(false);
      await recargarPartida(id);
      setAviso('');
      document.getElementById('inicio')?.scrollIntoView({ behavior: 'smooth' });
    } catch (error) {
      setAviso(error.message);
    } finally {
      setOcupado(false);
    }
  }

  return (
    <div className="app-shell">
      <header className="topbar">
        <img className="header-logo" src="/bingo.png" alt="Bingo musical" />
      </header>

      <main id="inicio" className="page">
        <section id="cuenta" className="account-panel panel" aria-labelledby="account-title">
          {usuario ? (
            <div className="account-signed">
              <div>
                <p className="eyebrow">CUENTA</p>
                <h2 id="account-title">Hola, {usuario.alias}</h2>
                <p>{usuario.email}</p>
              </div>
              <button type="button" className="button button-outline" onClick={cerrarSesion} disabled={ocupado}>
                Cerrar sesión
              </button>
            </div>
          ) : (
            <div className="account-layout">
              <div>
                <h2 id="account-title">Entra para jugar</h2>
                <div className="auth-tabs" role="group" aria-label="Tipo de cuenta">
                  <button type="button" className={authModo === 'login' ? 'is-selected' : ''} onClick={() => setAuthModo('login')}>Iniciar sesión</button>
                  <button type="button" className={authModo === 'register' ? 'is-selected' : ''} onClick={() => setAuthModo('register')}>Crear cuenta</button>
                </div>
              </div>
              <form className="auth-form" onSubmit={autenticar}>
                {authModo === 'register' && (
                  <label>
                    Alias
                    <input
                      autoComplete="nickname"
                      maxLength="30"
                      required
                      value={datosAuth.alias}
                      onChange={(evento) => setDatosAuth({ ...datosAuth, alias: evento.target.value })}
                    />
                  </label>
                )}
                <label>
                  Correo
                  <input
                    type="email"
                    autoComplete="email"
                    required
                    value={datosAuth.email}
                    onChange={(evento) => setDatosAuth({ ...datosAuth, email: evento.target.value })}
                  />
                </label>
                <label>
                  Contraseña
                  <input
                    type="password"
                    autoComplete={authModo === 'register' ? 'new-password' : 'current-password'}
                    required
                    value={datosAuth.password}
                    onChange={(evento) => setDatosAuth({ ...datosAuth, password: evento.target.value })}
                  />
                </label>
                <button className="button button-primary" type="submit" disabled={ocupado || !csrf}>
                  {authModo === 'register' ? 'Crear cuenta' : 'Entrar'} <span aria-hidden="true">→</span>
                </button>
              </form>
            </div>
          )}
        </section>

        <section className="welcome">
          <div>
            <h1>Bingo de la Música</h1>
          </div>
        </section>

        <div className="content-grid">
          <section className="panel setup-panel" aria-labelledby="setup-title">
            <div className="panel-heading">
              <span className="step-number">01</span>
              <div>
                <h2 id="setup-title">Prepara tu partida</h2>
              </div>
            </div>

            <fieldset className="choice-group">
              <legend>1. Tipo de partida</legend>
              <div className="mode-options">
                <button type="button" className={modo === 'simple' ? 'is-selected' : ''} aria-pressed={modo === 'simple'} onClick={() => cambiarModo('simple')}>
                  Simple
                </button>
                <button type="button" className={modo === 'mix' ? 'is-selected' : ''} aria-pressed={modo === 'mix'} onClick={() => cambiarModo('mix')}>
                  Mix
                </button>
              </div>
            </fieldset>

            <fieldset className="choice-group">
              <legend>2. Temas <span className="legend-hint">Puedes elegir varios</span></legend>
              <div className="chip-list">
                {TEMAS.map((tema) => (
                  <button
                    className={`choice-chip ${temasElegidos.includes(tema.id) ? 'is-selected' : ''}`}
                    type="button"
                    aria-pressed={temasElegidos.includes(tema.id)}
                    key={tema.id}
                    onClick={() => alternarTema(tema.id)}
                  >
                    {tema.nombre}
                  </button>
                ))}
              </div>
            </fieldset>

            <SelectorEmocion
              emociones={EMOCIONES}
              emocionesElegidas={emocionesElegidas}
              modo={modo}
              totalCanciones={totalCanciones}
              conteosDisponibles={disponibilidadCoincide ? disponibilidad.conteos_emocion : null}
              onAlternar={alternarEmocion}
            />

            <div className="draw-setting">
              <label htmlFor="song-count">4. Canciones en el sorteo</label>
              <div className="select-wrap">
                <select id="song-count" value={totalCanciones} onChange={(evento) => setTotalCanciones(Number(evento.target.value))}>
                  {[9, 10, 11, 12, 13, 14, 15].map((cantidad) => (
                    <option key={cantidad} value={cantidad}>{cantidad} canciones</option>
                  ))}
                </select>
                <span aria-hidden="true">⌄</span>
              </div>
            </div>

            <div className="setup-footer">
              <p><strong>{cancionesDisponibles.length}</strong> canciones disponibles</p>
              <button type="button" className="button button-primary" onClick={empezarPartida} disabled={!puedeCrear}>
                {partida ? 'Nueva partida' : 'Crear mi cartón'} <span aria-hidden="true">→</span>
              </button>
            </div>
            {cargandoCatalogo && <p className="inline-hint">Cargando catálogo…</p>}
            {!cargandoCatalogo && disponibilidad && !disponibilidad.disponible && (
              <p className="inline-hint">No hay suficientes canciones para esta combinación. Cambia las emociones o los temas.</p>
            )}
            {!usuario && <p className="inline-hint">Inicia sesión para guardar tu historial.</p>}
          </section>

          <section className="panel game-panel" aria-labelledby="game-title">
            <div className="panel-heading game-heading">
              <span className="step-number">02</span>
              <div>
                <h2 id="game-title">Tu cartón</h2>
              </div>
              {partida && <span className="round-count">{partida.ronda} / {partida.total_sorteo}</span>}
            </div>

            {partida ? (
              <>
                <Carton
                  canciones={partida.carton}
                  partidaCerrada={partidaCerrada}
                  ocupado={ocupado}
                  onMarcar={marcarCasilla}
                />

                <div className={`now-playing ${cancionActual ? '' : 'is-empty'}`}>
                  {!bingo && <div className="playing-icon" aria-hidden="true">{sonando ? '♫' : '♪'}</div>}
                  <div className="playing-copy">
                    <span className="eyebrow">{bingo ? '¡BINGO!' : sorteoTerminado ? 'FIN DEL SORTEO' : sonando ? 'ESCUCHANDO AHORA' : cancionActual ? 'CANCIÓN SORTEADA' : 'SIGUIENTE CANCIÓN'}</span>
                    <strong>{bingo ? '¡Cartón completo!' : cancionActual?.title || (sorteoTerminado ? 'Buen intento' : 'Pulsa escuchar para sortear')}</strong>
                    {!bingo && <small>{cancionActual?.artist || `${partida.ronda} de ${partida.total_sorteo} canciones`}</small>}
                  </div>
                  <div className="playing-actions">
                    {!partidaCerrada && (
                      <>
                        <button
                          type="button"
                          className="button button-outline"
                          onClick={reproducirActual}
                          disabled={sonando || ocupado || (sorteoTerminado && !cancionActual)}
                          aria-label={sonando ? 'La canción se está reproduciendo' : cancionActual ? 'Reproducir canción sorteada' : 'Sortear y reproducir canción'}
                        >
                          {sonando ? 'Sonando…' : cancionActual ? '▶ Escuchar' : '▶ Sortear y escuchar'}
                        </button>
                        {!sorteoTerminado && (
                          <button type="button" className="skip-button" onClick={avanzarSorteo} disabled={ocupado}>
                            Siguiente
                          </button>
                        )}
                      </>
                    )}
                    {partidaCerrada && <span className="round-count">{bingo ? 'Ganada' : 'Cerrada'}</span>}
                  </div>
                </div>

                <div className="game-progress">
                  <div className="progress-label">
                    <span>Progreso del sorteo</span>
                    <strong>{partida.ronda} / {partida.total_sorteo}</strong>
                  </div>
                  <div className="progress-track"><span style={{ width: `${(partida.ronda / partida.total_sorteo) * 100}%` }} /></div>
                </div>
              </>
            ) : (
              <div className="empty-card">
                <img className="empty-card-image" src="/bingo.png" alt="Bingo" />
                <strong>¡Que empiece la música!</strong>
              </div>
            )}

            {aviso && <p className="notice" role="status">{aviso}</p>}
            {partida && !partidaCerrada && (
              <button type="button" className="text-button exit-game" onClick={salirPartida} disabled={ocupado}>Salir de esta partida</button>
            )}
          </section>
        </div>

        <section id="historial" className="history-section" aria-labelledby="history-title">
          <div className="history-heading">
            <div>
              <h2 id="history-title">Historial</h2>
            </div>
          </div>
          {historial.length ? (
            <div className="history-list">
              {historial.map((entrada, indice) => (
                <div className="history-row" key={entrada.id}>
                  <span className="history-index">{String(indice + 1).padStart(2, '0')}</span>
                  <strong>Partida {entrada.modo === 'mix' ? 'mix' : 'simple'}</strong>
                  <span>{new Date(entrada.creado_en).toLocaleDateString('es-ES')}</span>
                  <span>{entrada.ronda} de {entrada.total_sorteo} canciones</span>
                  <button type="button" className="history-result" onClick={() => abrirPartida(entrada.id)}>
                    {entrada.estado === 'won' ? '¡Bingo!' : entrada.estado === 'active' ? 'Continuar' : entrada.estado === 'finished' ? 'Ver partida' : 'Abandonada'}
                  </button>
                </div>
              ))}
            </div>
          ) : (
            <p className="history-empty">{usuario ? 'Todavía no tienes partidas guardadas.' : 'Aquí aparecerán tus partidas cuando inicies sesión.'}</p>
          )}
        </section>
        <footer className="page-footer">
          <span>BINGO MUSICAL</span>
        </footer>
      </main>
      {resultadoDialogo && (
        <div className="result-modal-backdrop">
          <section
            className={`result-modal ${resultadoDialogo === 'bingo' ? 'result-modal-bingo' : ''}`}
            role="dialog"
            aria-modal="true"
            aria-labelledby="result-modal-title"
            aria-describedby={resultadoDialogo === 'linea' ? 'result-modal-message' : undefined}
          >
            {resultadoDialogo === 'linea' && (
              <div className="result-modal-icon" aria-hidden="true">♪</div>
            )}
            <p className="eyebrow">{resultadoDialogo === 'bingo' ? '¡BINGO!' : '¡LÍNEA!'}</p>
            <h2 id="result-modal-title">
              {resultadoDialogo === 'bingo' ? '¡Cartón completo!' : '¡Enhorabuena!'}
            </h2>
            {resultadoDialogo === 'linea' && (
              <p id="result-modal-message">Has completado una fila. ¡Sigue jugando!</p>
            )}
            <button
              type="button"
              className="button button-primary"
              autoFocus
              onClick={() => setResultadoDialogo(null)}
            >
              {resultadoDialogo === 'bingo' ? 'Cerrar' : 'Seguir jugando'}
            </button>
          </section>
        </div>
      )}
    </div>
  );
}

export default App;

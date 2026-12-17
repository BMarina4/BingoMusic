import { useCallback, useEffect, useRef, useState } from 'react';
import { api } from './lib/api.js';
import Carton from './components/Carton.jsx';
import Cuenta from './components/Cuenta.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';

export default function App() {
  const [canciones, setCanciones] = useState([]);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');
  const [sesion, setSesion] = useState({
    usuario: null,
    csrfToken: '',
    cargando: true,
    error: '',
  });
  const cargaInicialIniciada = useRef(false);

  const cargarSesion = useCallback(async () => {
    setSesion((anterior) => ({ ...anterior, cargando: true, error: '' }));
    try {
      const datos = await api('/api/session.php');
      setSesion({
        usuario: datos.usuario,
        csrfToken: datos.csrf_token,
        cargando: false,
        error: '',
      });
    } catch (e) {
      setSesion({ usuario: null, csrfToken: '', cargando: false, error: e.message });
    }
  }, []);

  useEffect(() => {
    let vigente = true;

    api('/api/catalogo.php')
      .then((datos) => {
        if (!Array.isArray(datos)) {
          throw new Error('PHP no devolvió un catálogo válido');
        }
        if (vigente) setCanciones(datos);
      })
      .catch((e) => {
        if (vigente) setError(e.message);
      })
      .finally(() => {
        if (vigente) setCargando(false);
      });

    return () => {
      vigente = false;
    };
  }, []);

  useEffect(() => {
    if (cargaInicialIniciada.current) return;
    cargaInicialIniciada.current = true;
    cargarSesion();
  }, [cargarSesion]);

  return (
    <main className="contenedor">
      <h1>Bingo musical</h1>
    <Cuenta
      cargandoSesion={sesion.cargando}
      errorSesion={sesion.error}
      csrfToken={sesion.csrfToken}
      usuario={sesion.usuario}
      onCambiarSesion={(usuario, csrfToken) => {
        setSesion({ usuario, csrfToken, cargando: false, error: '' });
      }}
      onReintentarSesion={cargarSesion}
    />
      <SelectorEmocion />
      {cargando && <p role="status">Cargando canciones…</p>}
      {error && <p className="aviso error" role="alert">{error}</p>}
      {!cargando && !error && (
        <Carton canciones={canciones.slice(0, 9)} />
      )}
    </main>
  );
}

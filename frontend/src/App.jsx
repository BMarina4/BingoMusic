import { useEffect, useState } from 'react';
import { api } from './lib/api.js';
import Carton from './components/Carton.jsx';
import SelectorEmocion from './components/SelectorEmocion.jsx';

export default function App() {
  const [canciones, setCanciones] = useState([]);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState('');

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

  return (
    <main className="contenedor">
      <h1>Bingo musical</h1>
      <SelectorEmocion />
      {cargando && <p role="status">Cargando canciones…</p>}
      {error && <p className="aviso error" role="alert">{error}</p>}
      {!cargando && !error && (
        <Carton canciones={canciones.slice(0, 9)} />
      )}
    </main>
  );
}

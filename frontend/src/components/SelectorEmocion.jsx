import { useState } from 'react';
import { postJson } from '../lib/api.js';
import { EMOCIONES, TEMAS } from '../lib/emociones.js';

export default function SelectorEmocion() {
  const [emotion, setEmotion] = useState('calma');
  const [temas, setTemas] = useState([]);
  const [mensaje, setMensaje] = useState('');

  function alternarTema(slug) {
    setTemas((actuales) => (
      actuales.includes(slug)
        ? actuales.filter((tema) => tema !== slug)
        : [...actuales, slug]
    ));
  }

  async function enviar(evento) {
    evento.preventDefault();

    try {
      const datos = await postJson('/api/disponibilidad.php', {
        emotion,
        themes: temas,
      });
      setMensaje(`PHP acepta «${datos.emotion}»`);
    } catch (e) {
      setMensaje(e.status ? `Error ${e.status}: ${e.message}` : e.message);
    }
  }

  return (
    <form className="tarjeta" onSubmit={enviar}>
      <label htmlFor="emotion">Emoción</label>
      <select
        id="emotion"
        value={emotion}
        onChange={(evento) => setEmotion(evento.target.value)}
      >
        {EMOCIONES.map((emocion) => (
          <option key={emocion.slug} value={emocion.slug}>
            {emocion.nombre}
          </option>
        ))}
        <option value="feliz">Feliz (provoca un 422)</option>
      </select>

      <fieldset>
        <legend>Temas</legend>
        {TEMAS.map((tema) => (
          <label key={tema.slug} className="chip">
            <input
              type="checkbox"
              checked={temas.includes(tema.slug)}
              onChange={() => alternarTema(tema.slug)}
            />
            {tema.nombre}
          </label>
        ))}
      </fieldset>

      <button type="submit">Comprobar con PHP</button>
      {mensaje && <p role="status">{mensaje}</p>}
    </form>
  );
}

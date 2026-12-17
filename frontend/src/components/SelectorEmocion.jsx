export default function SelectorEmocion({
  emociones,
  emocionesElegidas,
  modo,
  totalCanciones,
  conteosDisponibles,
  onAlternar,
}) {
  function estaDeshabilitada(emocion) {
    if (emocionesElegidas.includes(emocion.id) || !conteosDisponibles) return false;
    if (modo === 'simple') {
      return conteosDisponibles[emocion.id] < totalCanciones;
    }
    if (emocionesElegidas.length >= 2) return true;
    const minimo = emocionesElegidas.length === 0 ? 5 : 4;
    return conteosDisponibles[emocion.id] < minimo;
  }

  return (
    <fieldset className="choice-group">
      <legend>3. Emociones <span className="legend-hint">{modo === 'mix' ? 'Elige dos distintas' : 'Elige una'}</span></legend>
      <div className="chip-list">
        {emociones.map((emocion) => {
          const seleccionada = emocionesElegidas.includes(emocion.id);
          const deshabilitada = estaDeshabilitada(emocion);
          return (
            <button
              className={`choice-chip ${seleccionada ? 'is-selected' : ''}`}
              type="button"
              aria-pressed={seleccionada}
              key={emocion.id}
              onClick={() => onAlternar(emocion.id)}
              disabled={deshabilitada}
              title={deshabilitada ? 'No hay canciones suficientes para esta selección.' : undefined}
            >
              {emocion.nombre}
            </button>
          );
        })}
      </div>
    </fieldset>
  );
}

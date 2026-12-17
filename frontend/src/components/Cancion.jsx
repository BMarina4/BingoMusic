export default function Cancion({ cancion, posicion, partidaCerrada, ocupado, onMarcar }) {
  const marcada = cancion?.marcada;
  const escuchada = cancion?.ya_salio;

  return (
    <button
      type="button"
      className={`song-cell ${marcada ? 'is-marked' : ''} ${escuchada ? 'is-heard' : ''}`}
      aria-pressed={marcada}
      aria-label={`${cancion.title}, ${cancion.artist}${marcada ? ', marcada' : escuchada ? ', ya ha salido' : ', aún no ha salido'}`}
      onClick={() => onMarcar(posicion)}
      disabled={!escuchada || marcada || partidaCerrada || ocupado}
    >
      <span className="cell-index">{String(posicion + 1).padStart(2, '0')}</span>
      <strong>{cancion.title}</strong>
      <small>{cancion.artist}</small>
      <span className="mark-state">{marcada ? '✓ Marcada' : escuchada ? 'Tócame' : 'Por salir'}</span>
    </button>
  );
}

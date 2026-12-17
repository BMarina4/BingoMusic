import Cancion from './Cancion.jsx';

export default function Carton({ canciones, partidaCerrada, ocupado, onMarcar }) {
  return (
    <div className="carton" aria-label="Cartón de bingo de nueve canciones">
      {canciones.map((cancion, posicion) => (
        <Cancion
          key={cancion.id}
          cancion={cancion}
          posicion={posicion}
          partidaCerrada={partidaCerrada}
          ocupado={ocupado}
          onMarcar={onMarcar}
        />
      ))}
    </div>
  );
}

import Cancion from './Cancion.jsx';

export default function Carton({ canciones }) {
  return (
    <div className="carton" aria-label="Cartón de bingo de nueve canciones">
      {canciones.map((cancion) => (
        <Cancion key={cancion.id} cancion={cancion} />
      ))}
    </div>
  );
}

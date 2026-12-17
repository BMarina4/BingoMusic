export default function Cancion({ cancion }) {
  return (
    <div className="casilla">
      <strong>{cancion.title}</strong>
      <small>{cancion.artist}</small>
    </div>
  );
}

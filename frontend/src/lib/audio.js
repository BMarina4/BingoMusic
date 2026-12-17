export function reproducirCancion(cancion, onEnd, onError) {
  if (!cancion.audio_path) {
    throw new Error('Esta canción no tiene un archivo de audio disponible.');
  }

  const audio = new Audio(cancion.audio_path);
  let finalizada = false;
  let temporizador;
  const finalizar = () => {
    if (finalizada) return;
    finalizada = true;
    window.clearTimeout(temporizador);
    audio.pause();
    onEnd?.();
  };
  const limpiar = () => {
    if (finalizada) return;
    finalizada = true;
    window.clearTimeout(temporizador);
    audio.pause();
    audio.currentTime = 0;
  };
  audio.addEventListener('timeupdate', () => {
    if (audio.currentTime >= 20) finalizar();
  });
  audio.addEventListener('ended', finalizar, { once: true });
  audio.addEventListener('error', () => {
    if (finalizada) return;
    limpiar();
    onError?.(new Error('No se pudo reproducir el archivo de audio.'));
  }, { once: true });
  audio.currentTime = 10;
  audio.play()
    .then(() => {
      if (!finalizada) {
        temporizador = window.setTimeout(finalizar, 10000);
      }
    })
    .catch((error) => {
      if (finalizada) return;
      limpiar();
      onError?.(error);
    });
  return limpiar;
}

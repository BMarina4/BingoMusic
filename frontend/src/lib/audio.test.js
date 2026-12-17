import assert from 'node:assert/strict';
import test from 'node:test';
import { reproducirCancion } from './audio.js';

function prepararAudioFalso() {
  const audios = [];
  let temporizador;
  let duracionTemporizador;

  class AudioFalso {
    constructor(ruta) {
      this.src = ruta;
      this.currentTime = 0;
      this.eventos = {};
      this.pausas = 0;
      audios.push(this);
    }

    addEventListener(tipo, callback) {
      this.eventos[tipo] = callback;
    }

    play() {
      this.segundoDeInicio = this.currentTime;
      return Promise.resolve();
    }

    pause() {
      this.pausas += 1;
    }
  }

  const windowAnterior = globalThis.window;
  const audioAnterior = globalThis.Audio;
  globalThis.window = {
    setTimeout(callback, milisegundos) {
      temporizador = callback;
      duracionTemporizador = milisegundos;
      return 1;
    },
    clearTimeout() {},
  };
  globalThis.Audio = AudioFalso;

  return {
    audios,
    obtenerTemporizador: () => ({ callback: temporizador, duracion: duracionTemporizador }),
    restaurar() {
      if (windowAnterior === undefined) delete globalThis.window;
      else globalThis.window = windowAnterior;
      if (audioAnterior === undefined) delete globalThis.Audio;
      else globalThis.Audio = audioAnterior;
    },
  };
}

test('empieza en el segundo 10 y termina al llegar al segundo 20', async () => {
  const falso = prepararAudioFalso();
  try {
    let finales = 0;
    reproducirCancion({ audio_path: '/audio/cancion.mp3' }, () => { finales += 1; });
    const audio = falso.audios[0];
    await Promise.resolve();

    assert.equal(audio.segundoDeInicio, 10);
    assert.equal(falso.obtenerTemporizador().duracion, 10000);
    audio.currentTime = 20;
    audio.eventos.timeupdate();
    assert.equal(finales, 1);
    assert.equal(audio.pausas, 1);
  } finally {
    falso.restaurar();
  }
});

test('el temporizador también detiene la reproducción tras 10 segundos', async () => {
  const falso = prepararAudioFalso();
  try {
    let finales = 0;
    reproducirCancion({ audio_path: '/audio/cancion.mp3' }, () => { finales += 1; });
    await Promise.resolve();
    falso.obtenerTemporizador().callback();

    assert.equal(finales, 1);
    assert.equal(falso.audios[0].pausas, 1);
  } finally {
    falso.restaurar();
  }
});

test('rechaza canciones antiguas sin archivo de audio', () => {
  assert.throws(
    () => reproducirCancion({ audio_path: null }),
    /no tiene un archivo de audio/
  );
});

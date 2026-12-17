export async function api(ruta, opciones = {}) {
  let respuesta;
  try {
    respuesta = await fetch(ruta, {
      ...opciones,
      credentials: 'same-origin',
    });
  } catch {
    throw new Error('No hay conexión con PHP');
  }

  let json;
  try {
    json = await respuesta.json();
  } catch {
    throw new Error('PHP no devolvió JSON válido');
  }

  if (!respuesta.ok || json?.ok !== true) {
    const error = new Error(json?.error?.message ?? `HTTP ${respuesta.status}`);
    error.status = respuesta.status;
    error.code = json?.error?.code;
    throw error;
  }

  return json.data;
}

export function postJson(ruta, datos, csrf = null) {
  const headers = { 'Content-Type': 'application/json' };
  if (csrf) headers['X-CSRF-Token'] = csrf;

  return api(ruta, {
    method: 'POST',
    headers,
    body: JSON.stringify(datos),
  });
}

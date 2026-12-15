export async function api(ruta, opciones = {}) {
  const cabeceras = new Headers(opciones.headers ?? {});

  if (opciones.body && !cabeceras.has('Content-Type')) {
    cabeceras.set('Content-Type', 'application/json');
  }

  const respuesta = await fetch(ruta, {
    ...opciones,
    headers: cabeceras,
  });

  let resultado;

  try {
    resultado = await respuesta.json();
  } catch {
    throw new Error('PHP no devolvió una respuesta JSON válida.');
  }

  if (!respuesta.ok || resultado.ok !== true) {
    throw new Error(
      resultado.error?.message ?? `Error HTTP ${respuesta.status}`,
    );
  }

  return resultado.data;
}

// Mensaje a mostrar cuando el servidor rechaza una acción: el que mande él
// (general, tutoria o el primer campo con error) y, si no hay ninguno, el genérico.
export function mensajeError(errors, generico) {
  const e = errors ?? {};
  const primero = Object.values(e).find((v) => typeof v === "string" && v);
  return e.general || e.tutoria || primero || generico;
}

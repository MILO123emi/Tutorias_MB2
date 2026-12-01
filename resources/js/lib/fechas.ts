const corta = new Intl.DateTimeFormat("es-HN", {
  day: "numeric",
  month: "short",
  year: "numeric",
});
const larga = new Intl.DateTimeFormat("es-HN", {
  weekday: "long",
  day: "numeric",
  month: "long",
});

function fechaLocal(iso?: string | null): Date | undefined {
  if (!iso) return;
  const partes = /^(\d{4})-(\d{2})-(\d{2})(?:$|T| )/.exec(iso);
  if (!partes) return;
  const [, anio, mes, dia] = partes.map(Number);
  // Las fechas de calendario no deben desplazarse por la zona horaria.
  const fecha = new Date(anio, mes - 1, dia);
  if (
    fecha.getFullYear() !== anio ||
    fecha.getMonth() !== mes - 1 ||
    fecha.getDate() !== dia
  ) {
    return;
  }
  return fecha;
}

export function fechaCorta(iso?: string | null): string {
  const fecha = fechaLocal(iso);
  if (!fecha) return iso ?? "";
  const partes = corta.formatToParts(fecha);
  const parte = (tipo: Intl.DateTimeFormatPartTypes) =>
    partes.find((p) => p.type === tipo)?.value;
  return `${parte("day")} ${parte("month")?.replace(/\./g, "")} ${parte("year")}`;
}

export function fechaLarga(iso?: string | null): string {
  const fecha = fechaLocal(iso);
  return fecha ? larga.format(fecha).replace(",", "") : (iso ?? "");
}

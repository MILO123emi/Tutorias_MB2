import { onBeforeUnmount, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";

// Búsqueda con espera y orden por fecha de un listado. Todo vive en la URL (query string),
// así se conserva al paginar y al recargar. Los demás filtros de la URL no se tocan.
export function useFiltrosLista({ ordenPorDefecto: porDefecto = "desc", ruta } = {}) {
  // Puede ser un valor o una función (cuando el orden de fábrica cambia, p. ej. con la pestaña).
  const defecto = () => (typeof porDefecto === "function" ? porDefecto() : porDefecto);
  const page = usePage();
  const leer = () => new URL(page.url, "http://x").searchParams;
  const inicial = leer();
  const buscar = ref(inicial.get("buscar") ?? "");
  const orden = ref(["asc", "desc"].includes(inicial.get("orden")) ? inicial.get("orden") : defecto());
  const desde = ref(inicial.get("desde") ?? "");
  const hasta = ref(inicial.get("hasta") ?? "");
  let espera;

  function aplicar() {
    const actual = leer();
    const params = Object.fromEntries(actual.entries());
    delete params.page;
    if (buscar.value.trim()) params.buscar = buscar.value.trim();
    else delete params.buscar;
    if (desde.value) params.desde = desde.value;
    else delete params.desde;
    if (hasta.value) params.hasta = hasta.value;
    else delete params.hasta;
    if (orden.value !== defecto()) params.orden = orden.value;
    else delete params.orden;
    router.get(ruta ?? page.url.split("?")[0], params, { preserveState: true, preserveScroll: true, replace: true });
  }

  function alEscribir(valor) {
    buscar.value = valor;
    clearTimeout(espera);
    espera = setTimeout(aplicar, 300);
  }

  function alOrdenar(valor) {
    orden.value = valor;
    clearTimeout(espera);
    aplicar();
  }

  function alFechas(fechas) {
    desde.value = fechas.desde;
    hasta.value = fechas.hasta;
    clearTimeout(espera);
    aplicar();
  }

  function limpiar() {
    buscar.value = "";
    orden.value = defecto();
    desde.value = "";
    hasta.value = "";
    clearTimeout(espera);
    aplicar();
  }

  // Para páginas con su propio formulario de filtros: lo que hay que sumar a su consulta.
  function parametros() {
    const p = {};
    if (desde.value) p.desde = desde.value;
    if (hasta.value) p.hasta = hasta.value;
    if (buscar.value.trim()) p.buscar = buscar.value.trim();
    if (orden.value !== defecto()) p.orden = orden.value;
    return p;
  }

  function reiniciar() {
    clearTimeout(espera);
    buscar.value = "";
    orden.value = defecto();
    desde.value = "";
    hasta.value = "";
  }

  onBeforeUnmount(() => clearTimeout(espera));

  return { buscar, orden, desde, hasta, alFechas, alEscribir, alOrdenar, limpiar, parametros, reiniciar, hayFiltros: () => buscar.value.trim() !== "" || !!desde.value || !!hasta.value };
}

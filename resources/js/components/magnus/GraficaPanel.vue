<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { use } from "echarts/core";
import { BarChart, PieChart } from "echarts/charts";
import { GraphicComponent, GridComponent, LegendComponent, TooltipComponent } from "echarts/components";
import { CanvasRenderer } from "echarts/renderers";
import VChart from "vue-echarts";
import { useAppearance } from "@/composables/useAppearance";

use([CanvasRenderer, PieChart, BarChart, GridComponent, LegendComponent, TooltipComponent, GraphicComponent]);
const props = defineProps({ titulo: String, ariaLabel: String, datos: Array, tipo: String, series: Array, sufijo: { type: String, default: "" } });
const { resolvedAppearance } = useAppearance();
const ancho = ref(typeof window === "undefined" ? 1440 : window.innerWidth);
const cambiarAncho = () => (ancho.value = window.innerWidth);
onMounted(() => window.addEventListener("resize", cambiarAncho));
onBeforeUnmount(() => window.removeEventListener("resize", cambiarAncho));

const ETIQUETAS = {
  CONFIRMADA: "Confirmada", COMPLETADA: "Completada", CANCELADA_TUTOR: "Cancelada por el tutor",
  CANCELADA_ESTUDIANTE: "Cancelada por el estudiante", NO_ASISTIO_TUTOR: "El tutor no llegó",
  NO_ASISTIO_ESTUDIANTE: "El estudiante no asistió", SIN_CONFIRMAR: "Sin confirmar",
};
const etiqueta = (valor) => ETIQUETAS[valor] ?? valor;
const oscuro = computed(() => resolvedAppearance.value === "dark");
const tinta = computed(() => oscuro.value ? "#E2E8F0" : "#334155");
const tintaSuave = computed(() => oscuro.value ? "#CBD5E1" : "#475569");
const rejilla = computed(() => oscuro.value ? "#334155" : "#E2E8F0");
const colores = ["#0879B9", "#168A65", "#B66A08", "#6755B6", "#BD3F62", "#335DA8", "#517A31"];
const estadosCuenta = computed(() => props.datos?.filter((dato) => Number(dato.total) > 0).length ?? 0);
const tipoReal = computed(() => props.tipo === "dona" && estadosCuenta.value >= 6 ? "horizontal" : props.tipo);
const datosOrdenados = computed(() => tipoReal.value === "horizontal" ? [...(props.datos ?? [])].sort((a, b) => Number(b.total) - Number(a.total)) : (props.datos ?? []));
const nombres = computed(() => datosOrdenados.value.map((dato) => etiqueta(dato.nombre ?? dato.semana)));
const vacia = computed(() => props.tipo === "agrupadas"
  ? !props.datos?.some((dato) => props.series?.some((serie) => Number(dato[serie.clave]) > 0))
  : !props.datos?.some((dato) => Number(dato.total) > 0));
const totalDona = computed(() => props.datos?.reduce((total, dato) => total + Number(dato.total ?? 0), 0) ?? 0);
const eje = computed(() => ({ axisLine: { lineStyle: { color: rejilla.value } }, axisLabel: { color: tinta.value, fontSize: 12 }, splitLine: { lineStyle: { color: rejilla.value } } }));
// Nombres largos (campus, materias) se recortan para que no se monten; el tooltip y la tabla los muestran completos.
const etiquetaCategoria = computed(() => ({ ...eje.value.axisLabel, width: ancho.value <= 450 ? 90 : 140, overflow: "truncate" }));
const opcion = computed(() => {
  if (tipoReal.value === "dona") return {
    backgroundColor: "transparent", color: colores, textStyle: { color: tinta.value },
    tooltip: { trigger: "item", backgroundColor: oscuro.value ? "#0F172A" : "#FFFFFF", borderColor: rejilla.value, textStyle: { color: tinta.value } },
    legend: { type: "plain", bottom: 0, left: "center", itemGap: 12, textStyle: { color: tinta.value, fontSize: 12 }, formatter: etiqueta },
    graphic: [{ type: "text", left: "center", top: "40%", style: { text: String(totalDona.value), fill: tinta.value, fontSize: 22, fontWeight: 700, textAlign: "center" } }, { type: "text", left: "center", top: "51%", style: { text: "tutorías", fill: tintaSuave.value, fontSize: 11, textAlign: "center" } }],
    series: [{ type: "pie", radius: ["43%", "67%"], center: ["50%", "43%"], avoidLabelOverlap: true, label: { show: false }, animationDuration: 450, data: nombres.value.map((name, index) => ({ name, value: Number(props.datos?.[index]?.total ?? 0) })) }],
  };

  if (tipoReal.value === "agrupadas") return {
    backgroundColor: "transparent", color: colores, textStyle: { color: tinta.value },
    tooltip: { trigger: "axis", axisPointer: { type: "shadow" }, backgroundColor: oscuro.value ? "#0F172A" : "#FFFFFF", borderColor: rejilla.value, textStyle: { color: tinta.value } },
    legend: { bottom: 0, textStyle: { color: tinta.value, fontSize: 12 }, formatter: etiqueta },
    grid: { left: 8, right: 16, top: 14, bottom: ancho.value <= 450 ? 84 : 62, containLabel: true },
    xAxis: { type: "value", minInterval: 1, splitNumber: ancho.value <= 450 ? 3 : 5, ...eje.value },
    yAxis: { type: "category", inverse: true, data: nombres.value, ...eje.value, axisLabel: etiquetaCategoria.value },
    series: props.series?.map((serie, index) => ({ name: serie.nombre, type: "bar", stack: "total", data: props.datos?.map((dato) => Number(dato[serie.clave] ?? 0)), barMaxWidth: 26, animationDuration: 450, itemStyle: { color: colores[index % colores.length] } })) ?? [],
  };

  const horizontal = tipoReal.value === "horizontal";
  const valores = datosOrdenados.value.map((dato) => Number(dato.total));
  return {
    backgroundColor: "transparent", color: colores, textStyle: { color: tinta.value },
    tooltip: { trigger: "axis", axisPointer: { type: horizontal ? "shadow" : "line" }, backgroundColor: oscuro.value ? "#0F172A" : "#FFFFFF", borderColor: rejilla.value, textStyle: { color: tinta.value }, valueFormatter: (valor) => `${valor}${props.sufijo}` },
    grid: { left: horizontal ? 8 : 34, right: 22, top: 14, bottom: 38, containLabel: true },
    xAxis: horizontal
      ? { type: "value", splitNumber: ancho.value <= 450 ? 3 : 5, ...(props.sufijo.trim() === "/ 5" ? { max: 5 } : {}), ...eje.value, axisLabel: { ...eje.value.axisLabel, formatter: (valor) => `${valor}${props.sufijo}` } }
      : { type: "category", data: nombres.value, ...eje.value, axisLabel: { ...eje.value.axisLabel, interval: ancho.value <= 450 ? 1 : 0 } },
    yAxis: horizontal ? { type: "category", inverse: true, data: nombres.value, ...eje.value, axisLabel: etiquetaCategoria.value } : { type: "value", ...eje.value },
    series: [{ type: "bar", data: valores, barMaxWidth: 30, animationDuration: 450, itemStyle: { borderRadius: horizontal ? [0, 7, 7, 0] : [7, 7, 0, 0] } }],
  };
});
</script>

<template>
  <section class="tarjeta min-w-0 p-4 sm:p-5">
    <h2 class="titulo-seccion">{{ titulo }}</h2>
    <p v-if="vacia" class="py-12 text-center text-sm text-muted-foreground">Todavía no hay datos.</p>
    <div v-else class="mt-3 w-full" style="height: 18rem; min-height: 18rem">
      <VChart class="h-full w-full" :option="opcion" :autoresize="true" :aria-label="ariaLabel" role="img" />
    </div>
    <div style="position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0">
      <table>
      <caption>{{ titulo }}</caption>
      <thead><tr><th scope="col">Categoría</th><th v-if="tipo !== 'agrupadas'" scope="col">Cantidad</th><th v-for="serie in series" :key="serie.clave" scope="col">{{ serie.nombre }}</th></tr></thead>
      <tbody><tr v-for="dato in datos" :key="dato.nombre ?? dato.semana"><th scope="row">{{ etiqueta(dato.nombre ?? dato.semana) }}</th><td v-if="tipo !== 'agrupadas'">{{ dato.total }}{{ sufijo }}</td><td v-for="serie in series" :key="serie.clave">{{ dato[serie.clave] ?? 0 }}</td></tr></tbody>
      </table>
    </div>
  </section>
</template>

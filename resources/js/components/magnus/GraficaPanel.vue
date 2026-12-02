<script setup>
import { computed } from "vue";
import { use } from "echarts/core";
import { BarChart, PieChart } from "echarts/charts";
import { GridComponent, LegendComponent, TooltipComponent } from "echarts/components";
import { CanvasRenderer } from "echarts/renderers";
import VChart from "vue-echarts";

use([CanvasRenderer, PieChart, BarChart, GridComponent, LegendComponent, TooltipComponent]);
const temaMagnus = { backgroundColor: "transparent", color: ["#00a8e8", "#31c9a5", "#f5ad42", "#9b8afb", "#ee7183", "#4e86d9"], textStyle: { color: "#e8f3ff" } };

const props = defineProps({ titulo: String, ariaLabel: String, datos: Array, tipo: String });
const vacia = computed(() => !props.datos?.some((dato) => Number(dato.total) > 0));
const opcion = computed(() => {
  const labels = props.datos?.map((dato) => dato.nombre ?? dato.semana) ?? [];
  const values = props.datos?.map((dato) => Number(dato.total)) ?? [];
  const colors = ["#00a8e8", "#31c9a5", "#f5ad42", "#9b8afb", "#ee7183", "#4e86d9"];
  if (props.tipo === "dona") return {
    backgroundColor: "transparent", color: colors, textStyle: { color: "#e8f3ff" },
    tooltip: { trigger: "item" }, legend: { bottom: 0, textStyle: { color: "#d5e7f5" } },
    series: [{ type: "pie", radius: ["42%", "68%"], avoidLabelOverlap: true, animationDuration: 450,
      data: labels.map((name, index) => ({ name, value: values[index] })) }],
  };
  return {
    backgroundColor: "transparent", color: colors, textStyle: { color: "#e8f3ff" },
    tooltip: { trigger: "axis" }, grid: { left: props.tipo === "horizontal" ? 90 : 36, right: 18, top: 18, bottom: 42, containLabel: true },
    xAxis: props.tipo === "horizontal" ? { type: "value", axisLabel: { color: "#d5e7f5" }, splitLine: { lineStyle: { color: "#ffffff18" } } } : { type: "category", data: labels, axisLabel: { color: "#d5e7f5", rotate: 25 } },
    yAxis: props.tipo === "horizontal" ? { type: "category", data: labels, axisLabel: { color: "#d5e7f5" } } : { type: "value", axisLabel: { color: "#d5e7f5" }, splitLine: { lineStyle: { color: "#ffffff18" } } },
    series: [{ type: "bar", data: values, barMaxWidth: 34, animationDuration: 450, itemStyle: { borderRadius: props.tipo === "horizontal" ? [0, 7, 7, 0] : [7, 7, 0, 0] } }],
  };
});
</script>

<template>
  <section class="tarjeta min-w-0 p-4 sm:p-5">
    <h2 class="titulo-seccion">{{ titulo }}</h2>
    <p v-if="vacia" class="py-12 text-center text-sm text-muted-foreground">Todavía no hay datos.</p>
    <VChart v-else class="mt-3 h-72 w-full" :option="opcion" :theme="temaMagnus" :aria-label="ariaLabel" role="img" />
    <table class="sr-only"><caption>{{ titulo }}</caption><thead><tr><th scope="col">Categoría</th><th scope="col">Cantidad</th></tr></thead>
      <tbody><tr v-for="dato in datos" :key="dato.nombre ?? dato.semana"><th scope="row">{{ dato.nombre ?? dato.semana }}</th><td>{{ dato.total }}</td></tr></tbody></table>
  </section>
</template>

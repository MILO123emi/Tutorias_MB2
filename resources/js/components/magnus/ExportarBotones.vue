<script setup lang="ts">
import { computed } from "vue";
import { Download } from "@lucide/vue";

const props = defineProps<{
  tipo: string;
  filtros?: Record<string, unknown>;
  usuarioId?: number | string;
}>();

// Arma /admin/reportes/{tipo}?formato=...&filtros, sin mandar los vacíos.
const enlace = (formato: "csv" | "pdf") => {
  const parametros = new URLSearchParams({ formato });
  if (props.usuarioId !== undefined && props.usuarioId !== null) parametros.set("usuario_id", String(props.usuarioId));
  Object.entries(props.filtros ?? {}).forEach(([clave, valor]) => {
    if (valor !== null && valor !== undefined && valor !== "") parametros.set(clave, String(valor));
  });
  return `/admin/reportes/${props.tipo}?${parametros.toString()}`;
};
const csv = computed(() => enlace("csv"));
const pdf = computed(() => enlace("pdf"));
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Descargar reporte">
    <a :href="csv" class="boton-marca btn-contorno inline-flex items-center gap-2" download aria-label="Descargar reporte en CSV"><Download :size="16" aria-hidden="true" />CSV</a>
    <a :href="pdf" class="boton-marca btn-contorno inline-flex items-center gap-2" download aria-label="Descargar reporte en PDF"><Download :size="16" aria-hidden="true" />PDF</a>
  </div>
</template>

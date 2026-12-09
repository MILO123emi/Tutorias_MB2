<script setup>
import { computed } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import SelectMarca from "./SelectMarca.vue";
const props = defineProps({ facultades: { type: Array, default: () => [] }, propiedades: { type: Array, default: () => ["graficas"] } });
const page = usePage();
const actual = computed(() => new URL(page.url, "http://x"));
const seleccionada = computed(() => props.facultades.includes(actual.value.searchParams.get("facultad")) ? actual.value.searchParams.get("facultad") : "");
function elegir(valor) {
  const parametros = Object.fromEntries(actual.value.searchParams.entries());
  if (valor) parametros.facultad = valor;
  else delete parametros.facultad;
  router.get(actual.value.pathname, parametros, { only: props.propiedades, preserveState: true, preserveScroll: true, replace: true });
}
</script>
<template>
  <SelectMarca :model-value="seleccionada" label="Facultad" :items="[{ title: 'Todas', value: '' }, ...facultades.map((f) => ({ title: f, value: f }))]" @update:model-value="elegir" />
</template>

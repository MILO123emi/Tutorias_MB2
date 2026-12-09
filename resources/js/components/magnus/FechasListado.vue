<script setup>
import { useId } from "vue";
const props = defineProps({ desde: { type: String, default: "" }, hasta: { type: String, default: "" } });
const emit = defineEmits(["cambiar"]);
const id = useId();
function hoy() {
  const fecha = new Intl.DateTimeFormat("sv-SE", { timeZone: "America/Tegucigalpa" }).format(new Date());
  emit("cambiar", { desde: fecha, hasta: fecha });
}
</script>
<template>
  <div class="fechas-listado flex flex-col gap-3 sm:col-span-full sm:flex-row sm:flex-wrap sm:items-end">
    <div class="campo"><label :for="`${id}-desde`" class="text-sm font-semibold">Desde</label><input :id="`${id}-desde`" type="date" class="campo-control" :value="desde" @change="emit('cambiar', { desde: $event.target.value, hasta })" /></div>
    <div class="campo"><label :for="`${id}-hasta`" class="text-sm font-semibold">Hasta</label><input :id="`${id}-hasta`" type="date" class="campo-control" :value="hasta" @change="emit('cambiar', { desde, hasta: $event.target.value })" /></div>
    <button type="button" class="chip" @click="hoy">Hoy</button>
    <button type="button" class="chip" @click="emit('cambiar', { desde: '', hasta: '' })">Limpiar</button>
  </div>
</template>

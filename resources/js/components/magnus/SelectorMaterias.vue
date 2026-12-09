<script setup>
import { computed, ref } from "vue";

const props = defineProps({ lista: { type: Array, required: true }, seleccionadas: { type: Array, required: true }, máximo: { type: Number, default: 10 } });
const emit = defineEmits(["update:seleccionadas"]);
const busqueda = ref("");
const normalizar = (texto) => String(texto).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLocaleLowerCase();
const elegidas = computed(() => props.lista.filter((materia) => props.seleccionadas.includes(materia.id)));
const visibles = computed(() => {
  const q = normalizar(busqueda.value.trim());
  if (q) return props.lista.filter((m) => normalizar(m.nombre).includes(q));
  const ids = new Set(elegidas.value.map((m) => m.id));
  return [...elegidas.value, ...props.lista.filter((m) => !ids.has(m.id)).sort((a, b) => a.nombre.localeCompare(b.nombre)).slice(0, Math.max(0, props.máximo - ids.size))];
});
function alternar(id) { emit("update:seleccionadas", props.seleccionadas.includes(id) ? props.seleccionadas.filter((v) => v !== id) : [...props.seleccionadas, id]); }
</script>
<template>
  <div>
    <label class="mb-3 block text-sm font-semibold">Buscar materia<input v-model="busqueda" type="search" placeholder="Escriba el nombre de la materia" class="mt-1 min-h-11 w-full rounded-xl border border-input bg-background px-4 text-base font-normal text-foreground outline-none focus-visible:ring-2 focus-visible:ring-ring" /></label>
    <div class="mb-3 flex flex-wrap gap-2"><button v-for="m in elegidas" :key="m.id" type="button" class="chip chip-materia" :aria-label="`Quitar ${m.nombre}`" @click="alternar(m.id)">{{ m.nombre }} ×</button></div>
    <p aria-live="polite" class="mb-3 text-sm text-muted-foreground">{{ seleccionadas.length }} de {{ máximo }}</p>
    <p v-if="!busqueda" class="mb-3 text-sm text-muted-foreground">Mostrando {{ visibles.length }} de {{ lista.length }}. Use el buscador para ver las demás.</p>
    <p v-if="busqueda && !visibles.length">No hay materias con ese nombre.</p>
    <div role="group" aria-label="Materias disponibles" aria-required="true" class="grid gap-3 sm:grid-cols-2">
      <label v-for="m in visibles" :key="m.id" class="tarjeta flex cursor-pointer items-center gap-3 p-4">
        <input type="checkbox" :checked="seleccionadas.includes(m.id)" :disabled="!seleccionadas.includes(m.id) && seleccionadas.length >= máximo" @change="alternar(m.id)" />{{ m.nombre }}
      </label>
    </div>
    <p v-if="seleccionadas.length >= máximo" class="mt-2 text-sm text-muted-foreground">Ya llegaste al límite de {{ máximo }} materias.</p>
  </div>
</template>

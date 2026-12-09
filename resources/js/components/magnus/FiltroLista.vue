<script setup>
import { useId } from "vue";
import { Search } from "@lucide/vue";
import FechasListado from "./FechasListado.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";

// Buscador y selector de orden por fecha; se usa con useFiltrosLista.
defineProps({
  buscar: { type: String, default: "" },
  orden: { type: String, default: "desc" },
  etiqueta: { type: String, default: "Buscar" },
  placeholder: { type: String, default: "Buscar…" },
  // Algunos listados se ordenan por antigüedad: cambia solo el texto de las opciones.
  opciones: {
    type: Array,
    default: () => [
      { title: "Más recientes", value: "desc" },
      { title: "Más antiguos", value: "asc" },
    ],
  },
  sinOrden: Boolean,
  desde: { type: String, default: "" },
  hasta: { type: String, default: "" },
});
const emit = defineEmits(["buscar", "orden", "fechas"]);
const id = useId();
</script>

<template>
  <div class="tarjeta filtros p-5 mb-6" role="search">
    <div class="campo">
      <label :for="id" class="sr-only">{{ etiqueta }}</label>
      <div class="relative">
        <Search :size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
        <input
          :id="id"
          class="campo-control w-full"
          style="padding-left: 2.4rem"
          type="search"
          :value="buscar"
          :placeholder="placeholder"
          maxlength="120"
          @input="emit('buscar', $event.target.value)"
        />
      </div>
    </div>
    <SelectMarca
      v-if="!sinOrden"
      :model-value="orden"
      label="Orden"
      hide-label
      :items="opciones"
      @update:model-value="emit('orden', $event ?? opciones[0].value)"
    />
    <FechasListado v-if="!sinOrden" :desde="desde" :hasta="hasta" @cambiar="emit('fechas', $event)" />
  </div>
</template>

<script setup>
import { router, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { ChevronLeft } from "@lucide/vue";
const props = defineProps({
  title: String,
  subtitle: String,
  back: { type: [Boolean, String], default: false },
  brand: Boolean,
  corto: Boolean,
});
const volver = () =>
  typeof props.back === "string" ? router.visit(props.back) : window.history.back();
const campus = computed(() => usePage().props.auth?.user?.campus?.nombre);
</script>
<template>
  <div>
    <header class="banda-marca" :class="{ corto }">
      <div class="contenedor">
        <div class="flex items-center gap-4">
          <button v-if="back" class="btn-vidrio boton-icono" aria-label="Volver" @click="volver">
            <ChevronLeft :size="22" />
          </button>
          <div class="min-w-0 flex-1">
            <p class="marca-ceja">Magnus Academy · UNICAH<span v-if="campus"> · Campus {{ campus }}</span></p>
            <h1>{{ title }}</h1>
            <p v-if="subtitle" class="mt-3 text-sm text-blue-100">{{ subtitle }}</p>
          </div>
          <slot name="acciones" />
        </div>
        <slot name="extra" />
      </div>
    </header>
    <div v-if="$slots.default" class="contenido-flotante contenedor"><slot /></div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
const props = withDefaults(
  defineProps<{ size?: number; ring?: number; src?: string; nombre?: string }>(),
  { size: 52, ring: 2, nombre: "" },
);
const fallida = ref(false);
watch(
  () => props.src,
  () => {
    fallida.value = false;
  },
);
const iniciales = computed(() => {
  const palabras = props.nombre.trim().split(/\s+/).filter(Boolean);
  return palabras.length
    ? (
        palabras[0][0] + (palabras.length > 1 ? palabras[palabras.length - 1][0] : "")
      ).toLocaleUpperCase("es")
    : "M";
});
const colores = ["#0B2A7A", "#1240B5", "#075985", "#166534", "#6B21A8", "#9A3412"];
const color = computed(() => {
  const hash = Array.from(props.nombre.normalize("NFC")).reduce(
    (valor, letra) => (valor * 31 + letra.charCodeAt(0)) >>> 0,
    0,
  );
  return colores[hash % colores.length];
});
</script>
<template>
  <span
    class="avatar-magnus"
    :style="{
      width: `${size}px`,
      height: `${size}px`,
      borderWidth: `${ring}px`,
      background: color,
      color: '#fff',
      fontSize: `${size * 0.32}px`,
      fontWeight: 800,
    }"
    aria-hidden="true"
    ><img
      v-if="src && !fallida"
      :src="src"
      alt=""
      class="size-full object-cover"
      @error="fallida = true"
    /><span v-else>{{ iniciales }}</span></span
  >
</template>

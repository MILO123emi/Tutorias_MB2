<script setup lang="ts">
import { computed } from "vue";
const props = defineProps<{ texto: string }>();
const palabras = computed(() =>
  props.texto.trim().replace(/\s+([.,;:!?…])/g, "$1").split(/\s+/),
);
</script>
<template>
  <span
    ><template v-for="(palabra, i) in palabras" :key="`${i}-${palabra}`"
      ><span v-if="i">{{ " " }}</span
      ><span class="inline-block whitespace-nowrap" data-enter>{{ palabra }}</span></template
    ></span
  >
</template>

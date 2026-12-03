<script setup lang="ts">
import { animate, type JSAnimation } from "animejs";
import { onMounted, onBeforeUnmount, ref, watch } from "vue";
const props = defineProps<{ valor: number }>();
const counter = ref({ value: props.valor });
let animation: JSAnimation | undefined;
let media: MediaQueryList | undefined;
const run = () => {
  animation?.revert();
  counter.value.value = props.valor;
  if (!media?.matches)
    animation = animate(counter.value, {
      value: [0, props.valor],
      duration: 420,
      ease: "outQuart",
      modifier: (value: number) => Math.round(value),
    });
};
onMounted(() => {
  media = window.matchMedia("(prefers-reduced-motion: reduce)");
  media.addEventListener("change", run);
  run();
});
watch(() => props.valor, run);
onBeforeUnmount(() => {
  animation?.revert();
  media?.removeEventListener("change", run);
});
</script>
<template>
  <span class="kpi-numero inline-block" data-bounce :aria-label="String(valor)">{{
    Math.round(counter.value)
  }}</span>
</template>

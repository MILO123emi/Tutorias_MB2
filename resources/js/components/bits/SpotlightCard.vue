<!-- Adaptado de Vue Bits, © 2025 David Haz, MIT + Commons Clause; ver LICENSE.md. -->
<script setup lang="ts">
import { ref } from "vue";
const light = ref<HTMLElement>();
function move(event: PointerEvent) {
  if (
    event.pointerType === "touch" ||
    window.matchMedia("(prefers-reduced-motion: reduce)").matches
  )
    return;
  const rect = (event.currentTarget as HTMLElement).getBoundingClientRect();
  if (light.value)
    light.value.style.transform = `translate(${event.clientX - rect.left - 160}px, ${event.clientY - rect.top - 160}px)`;
}
</script>
<template>
  <div class="spotlight-card tarjeta" @pointermove="move">
    <span ref="light" class="spotlight-light" aria-hidden="true" />
    <div class="relative h-full"><slot /></div>
  </div>
</template>

<script setup>
import { useId } from "vue";

// Emblema de Magnus Academy (logo_magnus.xml del proyecto móvil): escudo azul, "M" amarilla y libro abierto.
defineProps({ size: { type: Number, default: 30 } });
const id = useId();
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 120 120" role="img" aria-label="Magnus Academy">
    <defs>
      <linearGradient :id="id" x1="20" y1="6" x2="100" y2="114" gradientUnits="userSpaceOnUse">
        <stop offset="0" stop-color="#2557D6" />
        <stop offset="1" stop-color="#03247A" />
      </linearGradient>
    </defs>
    <path
      d="M60,6 L104,19 L104,56 C104,84 85,103 60,114 C35,103 16,84 16,56 L16,19 Z"
      :fill="`url(#${id})`"
    />
    <path
      d="M60,13 L97,24 L97,56 C97,79 81,96 60,106 C39,96 23,79 23,56 L23,24 Z"
      fill="none"
      stroke="#F2A413"
      stroke-width="2.5"
    />
    <path
      d="M38,55 L38,32 L60,49 L82,32 L82,55"
      fill="none"
      stroke="#F2A413"
      stroke-width="7"
      stroke-linecap="round"
      stroke-linejoin="round"
    />
    <path d="M33,66 C42,62 52,62 59,68 L59,92 C52,87 42,87 33,90 Z" fill="#fff" />
    <path d="M87,66 C78,62 68,62 61,68 L61,92 C68,87 78,87 87,90 Z" fill="#E6EEFB" />
  </svg>
</template>

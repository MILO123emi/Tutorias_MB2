<script setup>
import Avatar from "@/components/magnus/Avatar.vue";
// Foto con aro amarillo e iniciales cuando no hay imagen.
defineProps({
  size: { type: Number, default: 52 },
  ring: { type: Number, default: 2 },
  src: String,
  nombre: String,
});
</script>
<template><Avatar :size="size" :ring="ring" :src="src" :nombre="nombre" /></template>

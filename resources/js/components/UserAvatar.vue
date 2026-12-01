<script setup>
// Foto redonda con aro amarillo; sin foto muestra la silueta (ic_person_placeholder).
defineProps({ size: { type: Number, default: 52 }, ring: { type: Number, default: 2 }, src: String })
</script>

<template>
  <div class="foto-redonda" :style="{ width: size + 'px', height: size + 'px', borderWidth: ring + 'px' }">
    <img v-if="src" :src="src" alt="" style="width: 100%; height: 100%; object-fit: cover" />
    <v-icon v-else icon="mdi-account" :size="size * 0.72" />
  </div>
</template>

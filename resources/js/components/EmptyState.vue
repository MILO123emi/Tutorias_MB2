<script setup>
defineProps({
  texto: String,
  mascota: { type: String, default: 'libros' }, // saludo | libros | pensando | pulgar | feliz
  accion: String,
})
defineEmits(['accion'])
</script>

<template>
  <div class="vacio">
    <img :src="`/img/magnus-${mascota}.webp`" alt="" />
    <div>{{ texto }}</div>
    <v-btn v-if="accion" class="btn-chico azul mt-3" @click="$emit('accion')">{{ accion }}</v-btn>
  </div>
</template>

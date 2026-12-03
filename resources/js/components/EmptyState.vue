<script setup>
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
defineProps({
  texto: String,
  mascota: { type: String, default: "pensando" }, // saludo | libros | pensando | pulgar | feliz
  accion: String,
});
defineEmits(["accion"]);
</script>
<template>
  <EstadoVacio :texto="texto" :mascota="mascota" :accion="accion" @accion="$emit('accion')" />
</template>

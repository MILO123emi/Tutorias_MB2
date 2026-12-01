<script setup lang="ts">
import Mascota from "./Mascota.vue";
import BotonMarca from "./BotonMarca.vue";
withDefaults(defineProps<{ texto?: string; mascota?: string; accion?: string }>(), {
  mascota: "pensando",
});
defineEmits(["accion"]);
</script>
<template>
  <div class="estado-vacio">
    <span class="vacio-halo"><Mascota :tipo="mascota" /></span>
    <p>{{ texto }}</p>
    <BotonMarca v-if="accion" variante="contorno" @click="$emit('accion')">{{ accion }}</BotonMarca>
  </div>
</template>

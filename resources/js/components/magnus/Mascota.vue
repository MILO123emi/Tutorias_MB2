<script setup lang="ts">
withDefaults(defineProps<{ tipo?: string; flotar?: boolean }>(), {
  tipo: "pensando",
  flotar: false,
});
const imagenes: Record<string, string> = {
  pensando: "magnuspensando1",
  libros: "magnuslibros",
  pulgar: "magnuspulgararriba",
  feliz: "magnussaltando",
  saludo: "magnus1",
};
</script>
<template>
  <span class="mascota-marco" data-bounce
    ><img
      :src="`/images/${imagenes[tipo] || imagenes.pensando}.webp`"
      alt=""
      width="256"
      height="256"
      :data-float="flotar || undefined"
      class="mascota-magnus"
  /></span>
</template>

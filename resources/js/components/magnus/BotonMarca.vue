<script setup lang="ts">
import { Button } from "@/components/ui/button";
withDefaults(
  defineProps<{
    variante?: "primario" | "sol" | "vidrio" | "contorno" | "peligro";
    type?: "button" | "submit" | "reset";
  }>(),
  { variante: "primario", type: "button" },
);
</script>
<template>
  <Button variant="ghost" :type="type" :class="['boton-marca', `btn-${variante}`]"><slot /></Button>
</template>

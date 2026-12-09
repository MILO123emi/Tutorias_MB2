<script setup lang="ts">
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
withDefaults(
  defineProps<{
    variante?: "primario" | "sol" | "vidrio" | "contorno" | "peligro";
    type?: "button" | "submit" | "reset";
    // Mientras envía: se desactiva y muestra el indicador de carga.
    cargando?: boolean;
  }>(),
  { variante: "primario", type: "button", cargando: false },
);
</script>
<template>
  <Button
    variant="ghost"
    :type="type"
    :class="['boton-marca', `btn-${variante}`]"
    :disabled="cargando || undefined"
    :aria-busy="cargando || undefined"
    ><Spinner v-if="cargando" aria-hidden="true" /><slot
  /></Button>
</template>

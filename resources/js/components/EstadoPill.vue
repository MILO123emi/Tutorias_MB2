<script setup>
import { computed } from 'vue'

// Estados de una tutoría vistos por el tutor (mismos textos que strings.xml del móvil).
const props = defineProps({ estado: String })
const MAPA = {
  CONFIRMADA: ['Confirmada', 'pill-azul'],
  COMPLETADA: ['Completada', 'pill-verde'],
  SIN_CONFIRMAR: ['Sin confirmar', 'pill-amarillo'],
  NO_ASISTIO_TUTOR: ['No asististe', 'pill-rojo'],
  NO_ASISTIO_ESTUDIANTE: ['No asistió el estudiante', 'pill-rojo'],
  CANCELADA_TUTOR: ['Cancelada por vos', 'pill-rojo'],
  CANCELADA_ESTUDIANTE: ['Cancelada por el estudiante', 'pill-rojo'],
}
const info = computed(() => MAPA[props.estado] ?? [props.estado, 'pill-gris'])
</script>

<template><span class="pill" :class="info[1]">{{ info[0] }}</span></template>

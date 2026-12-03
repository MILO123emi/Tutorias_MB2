<script setup>
import { computed } from "vue";

// Estados de una tutoría (mismos textos que strings.xml del móvil).
// `vista` indica quién la mira: el texto de las cancelaciones y las inasistencias cambia según el rol.
const props = defineProps({
  estado: String,
  vista: { type: String, default: "tutor" }, // tutor | estudiante
});

const MAPA_TUTOR = {
  CONFIRMADA: ["Confirmada", "pill-azul"],
  COMPLETADA: ["Completada", "pill-verde"],
  SIN_CONFIRMAR: ["Sin confirmar", "pill-amarillo"],
  NO_ASISTIO_TUTOR: ["Usted no asistió", "pill-rojo"],
  NO_ASISTIO_ESTUDIANTE: ["No asistió el estudiante", "pill-rojo"],
  CANCELADA_TUTOR: ["Cancelada por usted", "pill-rojo"],
  CANCELADA_ESTUDIANTE: ["Cancelada por el estudiante", "pill-rojo"],
};

const MAPA_ESTUDIANTE = {
  CONFIRMADA: ["Confirmada", "pill-azul"],
  COMPLETADA: ["Completada", "pill-verde"],
  SIN_CONFIRMAR: ["Sin confirmar", "pill-amarillo"],
  NO_ASISTIO_TUTOR: ["El tutor no asistió", "pill-rojo"],
  NO_ASISTIO_ESTUDIANTE: ["Usted no asistió", "pill-rojo"],
  CANCELADA_TUTOR: ["Cancelada por el tutor", "pill-rojo"],
  CANCELADA_ESTUDIANTE: ["Cancelada por usted", "pill-rojo"],
};

const POSTULACION = {
  REVISADA: ["Revisada", "pill-verde"],
  REVISADO: ["Revisado", "pill-verde"],
  PENDIENTE: ["Pendiente", "pill-amarillo"],
  APROBADO: ["Aprobada", "pill-verde"],
  INACTIVO: ["Inactivo", "pill-gris"],
  RECHAZADO: ["Rechazada", "pill-rojo"],
};

const info = computed(() => {
  const mapa = props.vista === "estudiante" ? MAPA_ESTUDIANTE : MAPA_TUTOR;
  return mapa[props.estado] ?? POSTULACION[props.estado] ?? [props.estado, "pill-gris"];
});
</script>

<template>
  <span class="pill whitespace-nowrap shrink-0" :class="info[1]">{{ info[0] }}</span>
</template>

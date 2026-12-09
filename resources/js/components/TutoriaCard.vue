<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { fechaCorta } from "@/lib/fechas";
import UserAvatar from "./UserAvatar.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";

// Tarjeta de la agenda del tutor (item_agenda.xml).
const props = defineProps({ tutoria: { type: Object, required: true } });
defineEmits(["reportar", "cancelar"]);

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, "0");
const horaTexto = (h) => `${pad(h)}:00`;
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`;
const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");

const cuando = computed(() => {
  const t = props.tutoria;
  const lugar = t.lugar ? ` (${t.lugar})` : "";
  return `${fechaCorta(t.fecha)} · ${horaTexto(t.horaInicio)} a ${horaTexto(t.horaFin)} · ${modalidadTexto(t.modalidad)}${lugar}`;
});
const empezo = computed(() => {
  const [y, m, d] = props.tutoria.fecha.split("-").map(Number);
  return Date.now() >= new Date(y, m - 1, d, props.tutoria.horaInicio).getTime();
});
// El plazo para reportar lo calcula el servidor con sus mismas reglas.
const reportable = computed(() => props.tutoria.puede_reportar_inasistencia === true);
const cancelable = computed(
  () =>
    props.tutoria.proxima &&
    !empezo.value &&
    ["CONFIRMADA", "SIN_CONFIRMAR"].includes(props.tutoria.estado),
);
import BotonMarca from "@/components/magnus/BotonMarca.vue";
</script>

<template>
  <article class="tarjeta p-5">
    <p class="mb-4 text-lg font-extrabold text-primary">{{ horaTexto(tutoria.horaInicio) }}</p>
    <div class="flex items-center" style="gap: 12px">
      <UserAvatar :size="52" :nombre="tutoria.estudiante.nombre" />
      <div style="flex: 1; min-width: 0">
        <div class="text-base font-bold truncate">{{ tutoria.estudiante.nombre }}</div>
        <div class="text-xs text-muted-foreground mt-1 truncate">
          {{ tutoria.estudiante.carrera }}
        </div>
      </div>
      <EstadoPill :estado="tutoria.estado" />
    </div>
    <div class="text-sm font-bold mt-4">{{ tutoria.materia }} · {{ tutoria.tema }}</div>
    <div class="text-xs text-muted-foreground mt-1">{{ cuando }}</div>
    <div class="text-xs text-muted-foreground mt-1">Nota: {{ tutoria.nota || "sin nota" }}</div>
    <div v-if="reportable || cancelable" class="flex mt-3" style="gap: 12px">
      <BotonMarca
        v-if="reportable"
        class="boton-marca btn-peligro flex-1"
        @click="$emit('reportar', tutoria)"
        >Reportar inasistencia</BotonMarca
      >
      <BotonMarca
        v-if="cancelable"
        class="boton-marca btn-peligro flex-1"
        @click="$emit('cancelar', tutoria)"
        >Cancelar</BotonMarca
      >
    </div>
    <Link :href="`/buzon?tutoria=${tutoria.id}`" class="mt-3 inline-block text-xs font-semibold text-muted-foreground underline-offset-4 hover:underline"
      >¿Algo salió mal? Envíe una queja sobre esta tutoría</Link
    >
  </article>
</template>

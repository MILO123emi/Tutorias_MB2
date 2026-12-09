<script setup>
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { fechaCorta } from "@/lib/fechas";
import UserAvatar from "./UserAvatar.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";

// Tarjeta de "Mis tutorías" vista por el estudiante. Los campos siguen el TutoriaResource de la API.
const props = defineProps({
  tutoria: { type: Object, required: true },
  ahora: { type: Number, default: () => Date.now() }, // ms; lo actualiza la página para que los botones cambien solos
});
defineEmits(["cancelar", "reportar", "calificar", "asistencia"]);

const pad = (n) => String(n).padStart(2, "0");
const horaTexto = (h) => `${pad(h)}:00`;
const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");

const cuando = computed(() => {
  const t = props.tutoria;
  const lugar = t.lugar_o_enlace ? ` (${t.lugar_o_enlace})` : "";
  return `${fechaCorta(t.fecha)} · ${horaTexto(t.hora_inicio)} a ${horaTexto(t.hora_fin)} · ${modalidadTexto(t.modalidad)}${lugar}`;
});

// Mismas reglas que TutoriaService: cancelar antes de empezar; reportar inasistencia del tutor una vez empezada.
const empezo = computed(() => {
  const [y, m, d] = props.tutoria.fecha.split("-").map(Number);
  return props.ahora >= new Date(y, m - 1, d, props.tutoria.hora_inicio).getTime();
});
const confirmada = computed(() => props.tutoria.estado === "CONFIRMADA");
const cancelable = computed(() => confirmada.value && !empezo.value);
// Los plazos de confirmar y reportar los calcula el servidor con sus mismas reglas.
const puedeConfirmar = computed(() => props.tutoria.puede_confirmar_asistencia === true);
const reportable = computed(() => props.tutoria.puede_reportar_inasistencia === true);
const calificable = computed(
  () => props.tutoria.estado === "COMPLETADA" && !props.tutoria.calificada,
);
const yaCalificada = computed(
  () => props.tutoria.estado === "COMPLETADA" && props.tutoria.calificada,
);
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import { Star } from "@lucide/vue";
</script>

<template>
  <article class="tarjeta p-5">
    <div class="flex items-center" style="gap: 12px">
      <UserAvatar :size="52" :src="tutoria.tutor.foto_url" :nombre="tutoria.tutor.name" />
      <div style="flex: 1; min-width: 0">
        <div class="text-base font-bold truncate">{{ tutoria.tutor.name }}</div>
        <div class="text-xs text-muted-foreground mt-1 truncate">{{ tutoria.materia.nombre }}</div>
      </div>
      <EstadoPill :estado="tutoria.estado" vista="estudiante" />
    </div>

    <div class="text-sm font-bold mt-4">{{ tutoria.tema }}</div>
    <div class="text-xs text-muted-foreground mt-1">{{ cuando }}</div>
    <div v-if="tutoria.descripcion" class="text-xs text-muted-foreground mt-1">
      Nota: {{ tutoria.descripcion }}
    </div>

    <div v-if="confirmada && !empezo" class="info-suave mt-3">
      Si no podrá asistir, cancele con tiempo para que el tutor libere la hora.
    </div>
    <div v-else-if="reportable" class="info-suave mt-3">
      ¿El tutor no llegó? Repórtelo y Bienestar revisará lo que pasó.
    </div>

    <div
      v-if="cancelable || puedeConfirmar || reportable || calificable || yaCalificada"
      class="flex mt-3"
      style="gap: 12px"
    >
      <BotonMarca
        v-if="cancelable"
        class="boton-marca btn-peligro flex-1"
        @click="$emit('cancelar', tutoria)"
        >Cancelar</BotonMarca
      >
      <BotonMarca
        v-if="puedeConfirmar"
        class="boton-marca btn-contorno flex-1"
        @click="$emit('asistencia', tutoria)"
        >Confirmar asistencia</BotonMarca
      >
      <BotonMarca
        v-if="reportable"
        class="boton-marca btn-peligro flex-1"
        @click="$emit('reportar', tutoria)"
        >Reportar inasistencia</BotonMarca
      >
      <BotonMarca
        v-if="calificable"
        class="boton-marca btn-contorno flex-1"
        @click="$emit('calificar', tutoria)"
      >
        <Star size="16" class="mr-1" />Calificar tutoría
      </BotonMarca>
      <span
        v-if="yaCalificada"
        class="inline-flex items-center text-muted-foreground text-xs"
        style="gap: 4px"
      >
        <Star size="16" />Ya calificaste esta tutoría
      </span>
    </div>
    <Link :href="`/buzon?tutoria=${tutoria.id}`" class="mt-3 inline-block text-xs font-semibold text-muted-foreground underline-offset-4 hover:underline"
      >¿Algo salió mal? Envíe una queja sobre esta tutoría</Link
    >
  </article>
</template>

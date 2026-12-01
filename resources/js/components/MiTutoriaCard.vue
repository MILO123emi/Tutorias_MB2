<script setup>
import { computed } from 'vue'
import UserAvatar from './UserAvatar.vue'
import EstadoPill from './EstadoPill.vue'

// Tarjeta de "Mis tutorías" vista por el estudiante. Los campos siguen el TutoriaResource de la API.
const props = defineProps({
  tutoria: { type: Object, required: true },
  ahora: { type: Number, default: () => Date.now() }, // ms; lo actualiza la página para que los botones cambien solos
})
defineEmits(['cancelar', 'reportar', 'calificar'])

const pad = (n) => String(n).padStart(2, '0')
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1)
const desdeIso = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) }
const horaTexto = (h) => `${pad(h)}:00`
const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')
const fechaCorta = (iso) =>
  cap(new Intl.DateTimeFormat('es-HN', { weekday: 'short', day: 'numeric', month: 'numeric' }).format(desdeIso(iso)).replace(/\./g, ''))

const cuando = computed(() => {
  const t = props.tutoria
  const lugar = t.lugar_o_enlace ? ` (${t.lugar_o_enlace})` : ''
  return `${fechaCorta(t.fecha)} · ${horaTexto(t.hora_inicio)} a ${horaTexto(t.hora_fin)} · ${modalidadTexto(t.modalidad)}${lugar}`
})

// Mismas reglas que TutoriaService: cancelar antes de empezar; reportar inasistencia del tutor una vez empezada.
const empezo = computed(() => {
  const [y, m, d] = props.tutoria.fecha.split('-').map(Number)
  return props.ahora >= new Date(y, m - 1, d, props.tutoria.hora_inicio).getTime()
})
const confirmada = computed(() => props.tutoria.estado === 'CONFIRMADA')
const cancelable = computed(() => confirmada.value && !empezo.value)
const reportable = computed(() => confirmada.value && empezo.value)
const calificable = computed(() => props.tutoria.estado === 'COMPLETADA' && !props.tutoria.calificada)
const yaCalificada = computed(() => props.tutoria.estado === 'COMPLETADA' && props.tutoria.calificada)
</script>

<template>
  <article class="tu-card pa-4">
    <div class="d-flex align-center" style="gap: 12px">
      <UserAvatar :size="52" :src="tutoria.tutor.foto_url" />
      <div style="flex: 1; min-width: 0">
        <div class="text-body-1 font-weight-bold text-truncate">{{ tutoria.tutor.name }}</div>
        <div class="text-caption t-muted mt-1 text-truncate">{{ tutoria.materia.nombre }}</div>
      </div>
      <EstadoPill :estado="tutoria.estado" vista="estudiante" />
    </div>

    <div class="text-body-2 font-weight-bold mt-4">{{ tutoria.tema }}</div>
    <div class="text-caption t-muted mt-1">{{ cuando }}</div>
    <div v-if="tutoria.descripcion" class="text-caption t-muted mt-1">Nota: {{ tutoria.descripcion }}</div>

    <div v-if="confirmada && !empezo" class="info-suave mt-3">
      Si no vas a poder asistir, cancelá con tiempo para que el tutor libere la hora.
    </div>
    <div v-else-if="reportable" class="info-suave mt-3">
      ¿El tutor no llegó? Reportalo y Bienestar revisará lo que pasó.
    </div>

    <div v-if="cancelable || reportable || calificable || yaCalificada" class="d-flex mt-3" style="gap: 12px">
      <v-btn v-if="cancelable" class="btn-chico rojo flex-1-1" @click="$emit('cancelar', tutoria)">Cancelar</v-btn>
      <v-btn v-if="reportable" class="btn-chico rojo flex-1-1" @click="$emit('reportar', tutoria)">Reportar inasistencia</v-btn>
      <v-btn v-if="calificable" class="btn-chico azul flex-1-1" @click="$emit('calificar', tutoria)">
        <v-icon icon="mdi-star-outline" size="16" class="mr-1" />Calificar tutoría
      </v-btn>
      <span v-if="yaCalificada" class="d-inline-flex align-center t-muted text-caption" style="gap: 4px">
        <v-icon icon="mdi-star" size="16" color="#FFC21F" />Ya calificaste esta tutoría
      </span>
    </div>
  </article>
</template>

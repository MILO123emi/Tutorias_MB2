<script setup>
import { computed } from 'vue'
import UserAvatar from './UserAvatar.vue'
import EstadoPill from './EstadoPill.vue'

// Tarjeta de la agenda del tutor (item_agenda.xml).
const props = defineProps({ tutoria: { type: Object, required: true } })
defineEmits(['reportar', 'cancelar', 'asistencia'])

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, '0')
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1)
const desdeIso = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) }
const fmt = (o) => new Intl.DateTimeFormat('es-HN', o)
const horaTexto = (h) => `${pad(h)}:00`
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`
const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')
const fechaCorta = (iso) => cap(fmt({ weekday: 'short', day: 'numeric', month: 'numeric' }).format(desdeIso(iso)).replace(/\./g, ''))

const cuando = computed(() => {
  const t = props.tutoria
  const lugar = t.lugar ? ` (${t.lugar})` : ''
  return `${fechaCorta(t.fecha)} · ${horaTexto(t.horaInicio)} a ${horaTexto(t.horaFin)} · ${modalidadTexto(t.modalidad)}${lugar}`
})
const empezo = computed(() => {
  const [y, m, d] = props.tutoria.fecha.split('-').map(Number)
  return Date.now() >= new Date(y, m - 1, d, props.tutoria.horaInicio).getTime()
})
const reportable = computed(() => props.tutoria.estado === 'CONFIRMADA' && empezo.value)
const cancelable = computed(() => props.tutoria.proxima && !empezo.value && ['CONFIRMADA', 'SIN_CONFIRMAR'].includes(props.tutoria.estado))
</script>

<template>
  <article class="tu-card pa-4">
    <div class="d-flex align-center" style="gap: 12px">
      <UserAvatar :size="52" />
      <div style="flex: 1; min-width: 0">
        <div class="text-body-1 font-weight-bold text-truncate">{{ tutoria.estudiante.nombre }}</div>
        <div class="text-caption t-muted mt-1 text-truncate">{{ tutoria.estudiante.carrera }}</div>
      </div>
      <EstadoPill :estado="tutoria.estado" />
    </div>
    <div class="text-body-2 font-weight-bold mt-4">{{ tutoria.materia }} · {{ tutoria.tema }}</div>
    <div class="text-caption t-muted mt-1">{{ cuando }}</div>
    <div class="text-caption t-muted mt-1">Nota: {{ tutoria.nota || 'sin nota' }}</div>
    <div v-if="reportable || cancelable" class="d-flex mt-3" style="gap: 12px">
      <v-btn v-if="reportable" class="btn-chico azul flex-1-1" @click="$emit('asistencia', tutoria)">Confirmar asistencia</v-btn>
      <v-btn v-if="reportable" class="btn-chico rojo flex-1-1" @click="$emit('reportar', tutoria)">Reportar inasistencia</v-btn>
      <v-btn v-if="cancelable" class="btn-chico rojo flex-1-1" @click="$emit('cancelar', tutoria)">Cancelar</v-btn>
    </div>
  </article>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import TutoriaCard from '../../components/TutoriaCard.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'

const props = defineProps({ tutorias: Object, tipo: String })
const tab = computed(() => props.tipo || 'hoy')
const tutorias = computed(() => (props.tutorias?.data ?? []).map((t) => ({ ...t, proxima: t.estado === 'CONFIRMADA', estudiante: { nombre: t.estudiante?.name, carrera: '' }, materia: t.materia?.nombre, horaInicio: t.hora_inicio, horaFin: t.hora_fin, lugar: t.lugar_o_enlace, nota: t.descripcion })))
const lista = computed(() => tutorias.value)
const cambiarTab = (tipo) => router.get('/tutor/agenda', { tipo }, { preserveState: true, preserveScroll: true })
const resumen = computed(() => {
  const n = lista.value.length
  if (!n) return ''
  if (tab.value === 'hoy') return `${n} ${n === 1 ? 'tutoría para hoy' : 'tutorías para hoy'}`
  return tab.value === 'proximas'
    ? `${n} ${n === 1 ? 'tutoría confirmada' : 'tutorías confirmadas'}`
    : `${n} ${n === 1 ? 'tutoría en el historial' : 'tutorías en el historial'}`
})

// Cancelar y reportar inasistencia piden un motivo
const dialogo = ref({ abierto: false, tipo: '', tutoria: null })
const abrir = (tipo, tutoria) => (dialogo.value = { abierto: true, tipo, tutoria })

const textos = computed(() =>
  dialogo.value.tipo === 'cancelar'
    ? {
        titulo: 'Cancelar tutoría',
        mensaje: 'El estudiante recibirá el motivo y la hora quedará libre.',
        boton: 'Cancelar tutoría',
      }
    : {
        titulo: 'Reportar inasistencia',
        mensaje: 'Contá qué pasó. Bienestar revisará el reporte.',
        boton: 'Enviar reporte',
      },
)

const snack = ref({ abierto: false, texto: '' })
const confirmar = (motivo) => {
  const t = dialogo.value.tutoria
  if (!t) return
  const cancelar = dialogo.value.tipo === 'cancelar'
  router.post(`/tutorias/${t.id}/${cancelar ? 'cancelar' : 'inasistencia'}`, { motivo }, { preserveScroll: true, onError: (errors) => { snack.value = { abierto: true, texto: errors.general || 'No se pudo completar la acción.' } } })
}
const confirmarAsistencia = (tutoria) => router.post(`/tutorias/${tutoria.id}/asistencia`, {}, { preserveScroll: true, onError: (errors) => { snack.value = { abierto: true, texto: errors.general || 'No se pudo confirmar la asistencia.' } } })
</script>

<template>
  <div>
    <AppHeader title="Agenda" subtitle="Las tutorías que vas a dar." brand>
      <div class="card-flotante d-inline-block pa-2" style="max-width: 100%">
        <div class="d-flex" style="gap: 8px">
          <button class="chip-tu" :class="{ on: tab === 'hoy' }" @click="cambiarTab('hoy')">Hoy</button>
          <button class="chip-tu" :class="{ on: tab === 'proximas' }" @click="cambiarTab('proximas')">Próximas</button>
          <button class="chip-tu" :class="{ on: tab === 'historial' }" @click="cambiarTab('historial')">Historial</button>
        </div>
      </div>
    </AppHeader>

    <div class="contenedor pagina">
      <p v-if="resumen" class="resumen mt-4 mb-3">{{ resumen }}</p>
      <div v-if="lista.length" class="grilla mt-2">
        <TutoriaCard
          v-for="t in lista"
          :key="t.id"
          :tutoria="t"
          @cancelar="abrir('cancelar', $event)"
          @reportar="abrir('reportar', $event)"
          @asistencia="confirmarAsistencia"
        />
      </div>
      <EmptyState
        v-else
        :texto="tab === 'hoy' ? 'No tenés tutorías para hoy.' : tab === 'proximas' ? 'No tenés tutorías próximas.' : 'Todavía no tenés tutorías en el historial.'"
      />
    </div>

    <MotivoDialog
      v-model="dialogo.abierto"
      :titulo="textos.titulo"
      :mensaje="textos.mensaje"
      :confirmar="textos.boton"
      @confirmar="confirmar"
    />
    <v-snackbar v-model="snack.abierto" timeout="2500" color="#1240B5" rounded="lg">{{ snack.texto }}</v-snackbar>
  </div>
</template>

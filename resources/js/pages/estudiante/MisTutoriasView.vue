<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import MiTutoriaCard from '../../components/MiTutoriaCard.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'
import CalificarDialog from '../../components/CalificarDialog.vue'

const props = defineProps({ tutorias: Object, tipo: String })
const tutorias = computed(() => props.tutorias?.data ?? [])

// Reloj propio para que "Cancelar" pase a "Reportar inasistencia" cuando empieza la tutoría.
const ahora = ref(Date.now())
let reloj
onMounted(() => { reloj = setInterval(() => (ahora.value = Date.now()), 60_000) })
onBeforeUnmount(() => clearInterval(reloj))

const tab = computed(() => props.tipo || 'proximas')

// La API separa así: próximas = CONFIRMADA; historial = todo lo demás (más reciente primero).
const lista = computed(() => {
  return tutorias.value
})

const porCalificar = computed(() => tutorias.value.filter((t) => t.estado === 'COMPLETADA' && !t.calificada).length)
const resumen = computed(() => {
  const n = lista.value.length
  if (!n) return ''
  return tab.value === 'proximas'
    ? `${n} ${n === 1 ? 'tutoría confirmada' : 'tutorías confirmadas'}`
    : `${n} ${n === 1 ? 'tutoría en el historial' : 'tutorías en el historial'}`
})

const snack = ref({ abierto: false, texto: '', error: false })
const avisar = (texto, error = false) => (snack.value = { abierto: true, texto, error })

// ── Cancelar / reportar inasistencia (piden un motivo) ──
const dialogo = ref({ abierto: false, tipo: '', tutoria: null })
const abrir = (tipo, tutoria) => (dialogo.value = { abierto: true, tipo, tutoria })

const textos = computed(() =>
  dialogo.value.tipo === 'cancelar'
    ? { titulo: 'Cancelar tutoría', mensaje: 'El tutor recibirá un aviso y la hora quedará libre.', boton: 'Cancelar tutoría' }
    : { titulo: 'Reportar inasistencia', mensaje: 'Contá qué pasó. Bienestar revisará el reporte.', boton: 'Enviar reporte' },
)

const confirmarMotivo = (motivo) => {
  const t = dialogo.value.tutoria
  if (!t) return
  const cancelar = dialogo.value.tipo === 'cancelar'
  router.post(`/tutorias/${t.id}/${cancelar ? 'cancelar' : 'inasistencia'}`, { motivo }, { preserveScroll: true, onError: (errors) => avisar(errors.general || 'No se pudo completar la acción.', true) })
}

// ── Calificar ──
const calificando = ref({ abierto: false, tutoria: null })
const abrirCalificar = (tutoria) => (calificando.value = { abierto: true, tutoria })

const confirmarCalificacion = ({ puntuacion, comentario }) => {
  const t = calificando.value.tutoria
  if (!t) return
  router.post(`/tutorias/${t.id}/calificar`, { puntuacion, comentario }, { preserveScroll: true, onError: (errors) => avisar(errors.general || 'No se pudo guardar la calificación.', true) })
}
const cambiarTab = (tipo) => router.get('/estudiante/mis-tutorias', { tipo }, { preserveState: true, preserveScroll: true })
</script>

<template>
  <div>
    <AppHeader title="Mis tutorías" subtitle="Seguí tus tutorías y calificá las que ya tuviste." brand>
      <div class="card-flotante d-inline-block pa-2" style="max-width: 100%">
        <div class="d-flex" style="gap: 8px">
          <button class="chip-tu" :class="{ on: tab === 'proximas' }" @click="cambiarTab('proximas')">Próximas</button>
          <button class="chip-tu" :class="{ on: tab === 'historial' }" @click="cambiarTab('historial')">
            Historial
            <span v-if="porCalificar" class="pill pill-sol" style="padding: 1px 8px">{{ porCalificar }}</span>
          </button>
        </div>
      </div>
    </AppHeader>

    <div class="contenedor pagina">
      <p v-if="resumen" class="resumen mt-4 mb-3">{{ resumen }}</p>
      <div v-if="lista.length" class="grilla mt-2">
        <MiTutoriaCard
          v-for="t in lista"
          :key="t.id"
          :tutoria="t"
          :ahora="ahora"
          @cancelar="abrir('cancelar', $event)"
          @reportar="abrir('reportar', $event)"
          @calificar="abrirCalificar"
        />
      </div>
      <EmptyState
        v-else
        :texto="tab === 'proximas' ? 'No tenés tutorías próximas.' : 'Todavía no tenés tutorías en el historial.'"
        :accion="tab === 'proximas' ? 'Buscar un tutor' : undefined"
        @accion="router.visit('/estudiante/explorar')"
      />

      <!-- Entrada a la postulación como tutor -->
      <a class="tu-card clic d-flex align-center pa-4 mt-6" style="gap: 14px" href="/estudiante/postulacion" @click.prevent="router.visit('/estudiante/postulacion')">
        <v-icon icon="mdi-school-outline" size="32" color="#1240B5" />
        <div style="flex: 1; min-width: 0">
          <div class="text-body-1 font-weight-bold">¿Querés dar tutorías?</div>
          <div class="text-caption t-muted mt-1">Postulate como tutor y ayudá a otros estudiantes de tu carrera.</div>
        </div>
        <v-icon icon="mdi-chevron-right" size="22" color="#5A6478" />
      </a>
    </div>

    <MotivoDialog
      v-model="dialogo.abierto"
      :titulo="textos.titulo"
      :mensaje="textos.mensaje"
      :confirmar="textos.boton"
      @confirmar="confirmarMotivo"
    />
    <CalificarDialog v-model="calificando.abierto" :tutor="calificando.tutoria?.tutor.name" @confirmar="confirmarCalificacion" />
    <v-snackbar v-model="snack.abierto" timeout="2800" :color="snack.error ? '#DC2626' : '#1240B5'" rounded="lg">{{ snack.texto }}</v-snackbar>
  </div>
</template>

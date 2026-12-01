<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import MiTutoriaCard from '../../components/MiTutoriaCard.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'
import CalificarDialog from '../../components/CalificarDialog.vue'

// ── Datos de ejemplo (misma forma que TutoriaResource): reemplazar por GET /api/v1/mis-tutorias?tipo=proximas|historial ──
const fechaOffset = (dias) => {
  const d = new Date()
  d.setDate(d.getDate() + dias)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const base = { descripcion: '', modalidad: 'PRESENCIAL', lugar_o_enlace: 'Biblioteca', calificada: false }

const tutorias = ref([
  { ...base, id: 301, estado: 'CONFIRMADA', tutor: { id: 1, name: 'Denis Zuniga', foto_url: null }, materia: { id: 1, nombre: 'Cálculo I' }, tema: 'Derivadas implícitas', fecha: fechaOffset(1), hora_inicio: 14, hora_fin: 15 },
  { ...base, id: 302, estado: 'CONFIRMADA', tutor: { id: 2, name: 'María López', foto_url: null }, materia: { id: 4, nombre: 'Programación' }, tema: 'Recursividad', fecha: fechaOffset(3), hora_inicio: 9, hora_fin: 10, modalidad: 'VIRTUAL', lugar_o_enlace: 'https://meet.example/maria', descripcion: 'Llevar el ejercicio 4' },
  { ...base, id: 303, estado: 'CONFIRMADA', tutor: { id: 4, name: 'Ana Ruiz', foto_url: null }, materia: { id: 7, nombre: 'Estructuras de datos' }, tema: 'Árboles binarios', fecha: fechaOffset(-1), hora_inicio: 10, hora_fin: 11, lugar_o_enlace: 'Aula 204' },
  { ...base, id: 401, estado: 'COMPLETADA', tutor: { id: 1, name: 'Denis Zuniga', foto_url: null }, materia: { id: 2, nombre: 'Álgebra' }, tema: 'Matrices y determinantes', fecha: fechaOffset(-3), hora_inicio: 15, hora_fin: 16 },
  { ...base, id: 402, estado: 'COMPLETADA', calificada: true, tutor: { id: 2, name: 'María López', foto_url: null }, materia: { id: 5, nombre: 'Bases de datos' }, tema: 'Normalización', fecha: fechaOffset(-7), hora_inicio: 8, hora_fin: 9 },
  { ...base, id: 403, estado: 'CANCELADA_ESTUDIANTE', tutor: { id: 3, name: 'Luis Pérez', foto_url: null }, materia: { id: 6, nombre: 'Estadística' }, tema: 'Distribución normal', fecha: fechaOffset(-8), hora_inicio: 11, hora_fin: 12, modalidad: 'VIRTUAL', lugar_o_enlace: 'https://meet.example/luis' },
  { ...base, id: 404, estado: 'NO_ASISTIO_TUTOR', tutor: { id: 5, name: 'Pedro Díaz', foto_url: null }, materia: { id: 8, nombre: 'Contabilidad' }, tema: 'Balance general', fecha: fechaOffset(-10), hora_inicio: 16, hora_fin: 17 },
])

// Reloj propio para que "Cancelar" pase a "Reportar inasistencia" cuando empieza la tutoría.
const ahora = ref(Date.now())
let reloj
onMounted(() => { reloj = setInterval(() => (ahora.value = Date.now()), 60_000) })
onBeforeUnmount(() => clearInterval(reloj))

const tab = ref('proximas')

// La API separa así: próximas = CONFIRMADA; historial = todo lo demás (más reciente primero).
const lista = computed(() => {
  const proximas = tutorias.value
    .filter((t) => t.estado === 'CONFIRMADA')
    .sort((a, b) => (a.fecha + a.hora_inicio).localeCompare(b.fecha + b.hora_inicio))
  const historial = tutorias.value
    .filter((t) => t.estado !== 'CONFIRMADA')
    .sort((a, b) => (b.fecha + String(b.hora_inicio).padStart(2, '0')).localeCompare(a.fecha + String(a.hora_inicio).padStart(2, '0')))
  return tab.value === 'proximas' ? proximas : historial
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

// Reemplazar el cuerpo por:
//   POST /api/v1/tutorias/{id}/cancelar     { motivo }  -> CANCELADA_ESTUDIANTE
//   POST /api/v1/tutorias/{id}/inasistencia { motivo }  -> NO_ASISTIO_TUTOR
// Errores 403/409/422 traen { message }: mostrarlos con avisar(message, true) y no tocar la lista.
const confirmarMotivo = (motivo) => {
  const t = dialogo.value.tutoria
  if (!t) return
  const cancelar = dialogo.value.tipo === 'cancelar'
  t.estado = cancelar ? 'CANCELADA_ESTUDIANTE' : 'NO_ASISTIO_TUTOR'
  avisar(cancelar ? 'Tutoría cancelada.' : 'Reporte enviado.')
}

// ── Calificar ──
const calificando = ref({ abierto: false, tutoria: null })
const abrirCalificar = (tutoria) => (calificando.value = { abierto: true, tutoria })

// Reemplazar por POST /api/v1/tutorias/{id}/calificar { puntuacion, comentario }  (409 si ya se calificó)
const confirmarCalificacion = ({ puntuacion, comentario }) => {
  const t = calificando.value.tutoria
  if (!t) return
  t.calificada = true
  avisar('¡Gracias por calificar!')
}
</script>

<template>
  <div>
    <AppHeader title="Mis tutorías" subtitle="Seguí tus tutorías y calificá las que ya tuviste." brand>
      <div class="card-flotante d-inline-block pa-2" style="max-width: 100%">
        <div class="d-flex" style="gap: 8px">
          <button class="chip-tu" :class="{ on: tab === 'proximas' }" @click="tab = 'proximas'">Próximas</button>
          <button class="chip-tu" :class="{ on: tab === 'historial' }" @click="tab = 'historial'">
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

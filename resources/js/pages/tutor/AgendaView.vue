<script setup>
import { computed, ref } from 'vue'
import AppHeader from '../../components/AppHeader.vue'
import TutoriaCard from '../../components/TutoriaCard.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'

// ── Datos de ejemplo: reemplazar por la API ──
const fechaOffset = (dias) => {
  const d = new Date()
  d.setDate(d.getDate() + dias)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

const tutorias = ref([
  { id: 101, estado: 'CONFIRMADA', proxima: true, estudiante: { nombre: 'Juan Pérez', carrera: 'Ing. en Sistemas' }, materia: 'Cálculo I', tema: 'Derivadas implícitas', fecha: fechaOffset(1), horaInicio: 14, horaFin: 15, modalidad: 'PRESENCIAL', lugar: 'Biblioteca', nota: '' },
  { id: 102, estado: 'CONFIRMADA', proxima: true, estudiante: { nombre: 'Karla Mendoza', carrera: 'Ing. Industrial' }, materia: 'Álgebra', tema: 'Matrices y determinantes', fecha: fechaOffset(2), horaInicio: 9, horaFin: 10, modalidad: 'VIRTUAL', lugar: 'https://meet.example/denis', nota: 'Llevar ejercicios del taller 3' },
  { id: 103, estado: 'SIN_CONFIRMAR', proxima: true, estudiante: { nombre: 'Allan Galindo', carrera: 'Administración' }, materia: 'Física I', tema: 'Cinemática', fecha: fechaOffset(4), horaInicio: 10, horaFin: 11, modalidad: 'PRESENCIAL', lugar: 'Aula 204', nota: '' },
  { id: 201, estado: 'COMPLETADA', proxima: false, estudiante: { nombre: 'María López', carrera: 'Ing. en Sistemas' }, materia: 'Programación', tema: 'Recursividad', fecha: fechaOffset(-3), horaInicio: 15, horaFin: 16, modalidad: 'PRESENCIAL', lugar: 'Biblioteca', nota: 'Muy buena sesión' },
  { id: 202, estado: 'NO_ASISTIO_ESTUDIANTE', proxima: false, estudiante: { nombre: 'Luis Pérez', carrera: 'Ing. Industrial' }, materia: 'Estadística', tema: 'Distribución normal', fecha: fechaOffset(-6), horaInicio: 8, horaFin: 9, modalidad: 'VIRTUAL', lugar: 'https://meet.example/denis', nota: '' },
  { id: 203, estado: 'CANCELADA_TUTOR', proxima: false, estudiante: { nombre: 'Pedro Díaz', carrera: 'Administración' }, materia: 'Contabilidad', tema: 'Balance general', fecha: fechaOffset(-8), horaInicio: 11, horaFin: 12, modalidad: 'PRESENCIAL', lugar: 'Cafetería', nota: '' },
])

const tab = ref('proximas')

const lista = computed(() => tutorias.value.filter((t) => t.proxima === (tab.value === 'proximas')))
const resumen = computed(() => {
  const n = lista.value.length
  if (!n) return ''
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
const confirmar = () => {
  const t = dialogo.value.tutoria
  if (!t) return
  t.estado = dialogo.value.tipo === 'cancelar' ? 'CANCELADA_TUTOR' : 'NO_ASISTIO_ESTUDIANTE'
  t.proxima = false
  snack.value = {
    abierto: true,
    texto: dialogo.value.tipo === 'cancelar' ? 'Tutoría cancelada.' : 'Reporte enviado.',
  }
}
</script>

<template>
  <div>
    <AppHeader title="Agenda" subtitle="Las tutorías que vas a dar." brand>
      <div class="card-flotante d-inline-block pa-2" style="max-width: 100%">
        <div class="d-flex" style="gap: 8px">
          <button class="chip-tu" :class="{ on: tab === 'proximas' }" @click="tab = 'proximas'">Próximas</button>
          <button class="chip-tu" :class="{ on: tab === 'historial' }" @click="tab = 'historial'">Historial</button>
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
        />
      </div>
      <EmptyState
        v-else
        :texto="tab === 'proximas' ? 'No tenés tutorías próximas.' : 'Todavía no tenés tutorías en el historial.'"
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
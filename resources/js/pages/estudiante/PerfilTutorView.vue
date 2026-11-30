<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import UserAvatar from '../../components/UserAvatar.vue'
import EmptyState from '../../components/EmptyState.vue'
import AppHeader from '../../components/AppHeader.vue'

const props = defineProps({ id: [String, Number] })

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, '0')
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1)
const desdeIso = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d) }
const fmt = (o) => new Intl.DateTimeFormat('es-HN', o)
const horaTexto = (h) => `${pad(h)}:00`
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`
const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')
const fechaLarga = (iso) => cap(fmt({ weekday: 'long', day: 'numeric', month: 'short' }).format(desdeIso(iso)).replace('.', ''))
const diaCorto = (iso) => cap(fmt({ weekday: 'short' }).format(desdeIso(iso)).replace('.', ''))
const diaNumero = (iso) => String(desdeIso(iso).getDate())
const modalidadYLugar = (m, lugar) => (lugar ? `${modalidadTexto(m)} · ${lugar}` : modalidadTexto(m))
const isoLocal = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`

const tutor = computed(() => ({
  id: Number(props.id) || 1, name: 'Denis Zuniga', carrera: 'Ing. en Sistemas', promedio: 4.8, totalCalificaciones: 12, totalCumplidas: 15,
  bio: 'Estudiante de último año. Me gusta explicar con ejemplos y resolver ejercicios paso a paso.',
  materias: [{ id: 1, nombre: 'Cálculo I' }, { id: 2, nombre: 'Álgebra' }, { id: 3, nombre: 'Física I' }],
}))

const semanal = [
  ...[1, 3].flatMap((dia) => [8, 9, 14].map((hora) => ({ dia, hora, modalidad: 'PRESENCIAL', lugar: 'Biblioteca, 2.º piso' }))),
  ...[5].flatMap((dia) => [10, 11].map((hora) => ({ dia, hora, modalidad: 'VIRTUAL', lugar: 'https://meet.example/denis' }))),
]

const bloques = computed(() => {
  const salida = []
  const hoy = new Date()
  for (let i = 0; i < 14; i++) {
    const d = new Date(hoy.getFullYear(), hoy.getMonth(), hoy.getDate() + i)
    const dow = d.getDay() === 0 ? 7 : d.getDay()
    semanal.filter((s) => s.dia === dow).forEach((s) => {
      if (i === 0 && s.hora <= hoy.getHours()) return
      const fecha = isoLocal(d)
      salida.push({ clave: `${fecha}#${s.hora}`, fecha, horaInicio: s.hora, horaFin: s.hora + 1, modalidad: s.modalidad, lugar: s.lugar, disponible: (Number(fecha.slice(-2)) + s.hora) % 4 !== 0 })
    })
  }
  return salida
})
const fechas = computed(() => [...new Set(bloques.value.map((b) => b.fecha))])

const fecha = ref(null)
const elegido = ref(null)
const fechaActiva = computed(() => fecha.value ?? bloques.value.find((b) => b.disponible)?.fecha ?? fechas.value[0])
const delDia = computed(() => bloques.value.filter((b) => b.fecha === fechaActiva.value))

const esNuevo = computed(() => (tutor.value?.totalCalificaciones ?? 0) < 3)
const elegirFecha = (f) => { fecha.value = f; elegido.value = null }
const elegirBloque = (b) => { if (b.disponible) elegido.value = b }
const estilo = (b) => (!b.disponible ? 'ocupado' : elegido.value?.clave === b.clave ? 'elegido' : 'libre')
const estadoTexto = (b) => ({ ocupado: 'Ocupado', elegido: 'Elegido', libre: 'Disponible' }[estilo(b)])

const volver = () => window.history.back()

const solicitar = () => {
  const b = elegido.value
  router.get(`/estudiante/tutores/${tutor.value.id}/solicitar`, {
    tutor: tutor.value.name,
    fecha: b.fecha,
    hora: b.horaInicio,
    modalidad: b.modalidad,
    lugar: b.lugar,
  })
}
</script>


<template>
  <template v-if="tutor">
    <div class="encabezado-perfil">
      <AppHeader :title="tutor.name" :subtitle="tutor.carrera">
        <template #acciones>
          <button class="btn-vidrio" aria-label="Volver" @click="router.back()">
            <v-icon icon="mdi-chevron-left" size="24" />
          </button>
        </template>

        <div class="d-flex flex-column align-center text-center pt-2 pb-4">
          <UserAvatar :size="112" :ring="3" />
          <div class="pill-vidrio mt-3">
            <template v-if="esNuevo">
              <span class="font-weight-bold">Nuevo</span>
              <span class="text-caption" style="color: var(--sobre-azul)">menos de 3 calificaciones</span>
            </template>
            <template v-else>
              <v-icon icon="mdi-star" size="18" color="#FFC21F" />
              <span class="font-weight-bold">{{ tutor.promedio.toFixed(1) }}</span>
              <span class="text-caption" style="color: var(--sobre-azul)">{{ tutor.totalCalificaciones }} calificaciones</span>
            </template>
          </div>
        </div>
      </AppHeader>
    </div>

    <div class="flotante">
      <div class="contenedor perfil-grid">
        <!-- Datos del tutor -->
        <aside class="card-flotante pa-4 align-self-start">
          <div class="text-caption t-muted font-weight-bold">Materias</div>
          <div class="d-flex flex-wrap mt-2" style="gap: 6px">
            <span v-for="m in tutor.materias" :key="m.id" class="chip-tu chip-materia">{{ m.nombre }}</span>
          </div>
          <p v-if="tutor.bio" class="text-body-2 mt-3 mb-0">{{ tutor.bio }}</p>
          <span v-if="tutor.totalCumplidas" class="pill pill-amarillo mt-3">
            {{ tutor.totalCumplidas }} {{ tutor.totalCumplidas === 1 ? 'tutoría dada' : 'tutorías dadas' }}
          </span>
        </aside>

        <!-- Agenda -->
        <section class="pb-4">
          <div v-if="!bloques.length" class="tu-card"><EmptyState texto="Este tutor todavía no tiene horarios para reservar." /></div>
          <template v-else>
            <h2 class="seccion mt-1">Elegí una fecha</h2>
            <div class="fechas mt-2">
              <button v-for="f in fechas" :key="f" class="fecha" :class="{ on: f === fechaActiva }" @click="elegirFecha(f)">
                <span class="n">{{ diaCorto(f) }}</span><span class="d">{{ diaNumero(f) }}</span>
              </button>
            </div>

            <h2 class="seccion mt-5">Bloques del día</h2>
            <div class="d-flex mt-2" style="gap: 8px">
              <span class="pill pill-verde">Libre</span><span class="pill pill-amarillo">Ocupado</span><span class="pill pill-azul">Elegido</span>
            </div>
            <div class="bloques mt-3">
              <button v-for="b in delDia" :key="b.clave" class="bloque" :class="estilo(b)" :disabled="!b.disponible" @click="elegirBloque(b)">
                <span class="h">{{ rangoHoras(b.horaInicio, b.horaFin) }}</span>
                <span class="m">{{ modalidadTexto(b.modalidad) }} · {{ estadoTexto(b) }}</span>
              </button>
            </div>

            <div v-if="elegido" class="info-suave mt-3">
              <div class="font-weight-bold" style="color: var(--primary)">{{ modalidadYLugar(elegido.modalidad, elegido.lugar) }}</div>
              <div class="text-caption t-muted mt-1">{{ fechaLarga(elegido.fecha) }} · {{ rangoHoras(elegido.horaInicio, elegido.horaFin) }}</div>
            </div>
          </template>
        </section>
      </div>
    </div>

    <div class="contenedor pagina" style="padding-top: 0">
      <div class="barra-accion perfil-cta">
        <v-btn class="btn-grad" block :disabled="!elegido" @click="solicitar">
          {{ elegido ? 'Solicitar tutoría' : 'Elegí un bloque para solicitar' }}
        </v-btn>
      </div>
    </div>
  </template>

  <div v-else class="contenedor pagina pt-10"><EmptyState mascota="pensando" texto="Este tutor ya no está disponible." accion="Volver a explorar" @accion="router.push('/estudiante/explorar')" /></div>
</template>

<style scoped>
.perfil-grid { display: grid; gap: 16px; grid-template-columns: 1fr; }
@media (min-width: 960px) { .perfil-grid { grid-template-columns: 340px 1fr; } .perfil-cta { max-width: 420px; margin-left: calc(340px + 16px); } }
.fechas { display: flex; gap: 6px; overflow-x: auto; padding: 2px 2px 6px; }
.fecha { flex: none; width: 56px; height: 64px; border-radius: 20px; background: #fff; border: 1px solid var(--line); display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; font: inherit; transition: all .12s; }
.fecha .n { font-size: 11px; color: var(--grey); } .fecha .d { font-size: 16px; font-weight: 800; margin-top: 2px; }
.fecha.on { background: var(--primary); border-color: var(--primary); } .fecha.on .n { color: var(--sobre-azul); } .fecha.on .d { color: #fff; }
.bloques { display: grid; gap: 8px; grid-template-columns: repeat(2, 1fr); }
@media (min-width: 600px) { .bloques { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); } }
.bloque { text-align: left; padding: 10px 12px; border-radius: 10px; border: 1px solid; cursor: pointer; font: inherit; transition: transform .1s; }
.bloque .h { display: block; font-size: 13px; font-weight: 800; color: var(--ink); } .bloque .m { display: block; font-size: 10.5px; color: var(--grey); margin-top: 2px; }
.bloque.libre { background: var(--verde-claro); border-color: var(--verde); } .bloque.libre:hover { transform: translateY(-1px); }
.bloque.ocupado { background: var(--accent-container); border-color: var(--warning-text); opacity: .7; cursor: not-allowed; }
.bloque.elegido { background: var(--container); border-color: var(--primary); }
</style>

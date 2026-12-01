<script setup>
import { computed, ref } from 'vue'
import AppHeader from '../../components/AppHeader.vue'
import TutorCard from '../../components/TutorCard.vue'
import EmptyState from '../../components/EmptyState.vue'

const MI_CARRERA = 'Ing. en Sistemas'
const tutores = [
  { id: 1, name: 'Denis Zuniga', carrera: 'Ing. en Sistemas', promedio: 4.8, totalCalificaciones: 12, modalidades: ['PRESENCIAL', 'VIRTUAL'], materias: [{ id: 1, nombre: 'Cálculo I' }, { id: 2, nombre: 'Álgebra' }, { id: 3, nombre: 'Física I' }] },
  { id: 2, name: 'María López', carrera: 'Ing. en Sistemas', promedio: 4.5, totalCalificaciones: 8, modalidades: ['PRESENCIAL'], materias: [{ id: 4, nombre: 'Programación' }, { id: 5, nombre: 'Bases de datos' }] },
  { id: 3, name: 'Luis Pérez', carrera: 'Ing. Industrial', promedio: 0, totalCalificaciones: 1, modalidades: ['VIRTUAL'], materias: [{ id: 6, nombre: 'Estadística' }, { id: 3, nombre: 'Física I' }] },
  { id: 4, name: 'Ana Ruiz', carrera: 'Ing. en Sistemas', promedio: 4.9, totalCalificaciones: 21, modalidades: ['PRESENCIAL'], materias: [{ id: 4, nombre: 'Programación' }, { id: 7, nombre: 'Estructuras de datos' }, { id: 1, nombre: 'Cálculo I' }] },
  { id: 5, name: 'Pedro Díaz', carrera: 'Administración', promedio: 4.2, totalCalificaciones: 5, modalidades: ['PRESENCIAL'], materias: [{ id: 8, nombre: 'Contabilidad' }, { id: 9, nombre: 'Finanzas' }] },
  { id: 6, name: 'Sofía Mejía', carrera: 'Ing. en Sistemas', promedio: 0, totalCalificaciones: 0, modalidades: [], materias: [{ id: 2, nombre: 'Álgebra' }] },
]

const materiasDisponibles = [
  ...new Map(tutores.flatMap((t) => t.materias).map((m) => [m.id, m])).values(),
].sort((a, b) => a.nombre.localeCompare(b.nombre))

const buscar = ref('')
const carrera = ref('mi') 
const materia = ref(null)
const modalidad = ref(null) 

const filtrados = computed(() => {
  const q = buscar.value.trim().toLowerCase()
  return tutores.filter((t) =>
    (!q || t.name.toLowerCase().includes(q)) &&
    (carrera.value === 'todas' || t.carrera === MI_CARRERA) &&
    (!materia.value || t.materias.some((m) => m.id === materia.value.id)) &&
    (!modalidad.value || t.modalidades.includes(modalidad.value)),
  )
})

const resumen = computed(() => {
  const n = filtrados.value.length
  return `${carrera.value === 'mi' ? MI_CARRERA : 'Todas las carreras'} · ${n} ${n === 1 ? 'tutor' : 'tutores'}`
})

const alternar = (v) => (modalidad.value = modalidad.value === v ? null : v)
const limpiar = () => {
  buscar.value = ''
  carrera.value = 'todas'
  materia.value = null
  modalidad.value = null
}
</script>

<template>
  <div>
    <AppHeader title="Buscar tutores" subtitle="Encuentra a alguien que te explique." brand>
      <template #acciones>
        <button class="btn-vidrio" aria-label="Notificaciones" style="position: relative">
          <v-icon icon="mdi-bell-outline" size="22" />
          <span style="position: absolute; top: 9px; right: 10px; width: 10px; height: 10px; border-radius: 50%; background: var(--accent)" />
        </button>
      </template>
      <div class="card-flotante d-flex align-center px-4" style="height: 52px; gap: 12px">
        <v-icon icon="mdi-magnify" size="20" color="#5A6478" />
        <input v-model="buscar" class="buscador" type="search" placeholder="Buscar tutor por nombre" />
      </div>
    </AppHeader>

    <div class="contenedor pagina">
      <div class="d-flex flex-wrap align-center mt-3" style="gap: 8px">
        <button class="chip-tu" :class="{ on: carrera === 'mi' }" @click="carrera = 'mi'">Mi carrera</button>
        <button class="chip-tu" :class="{ on: carrera === 'todas' }" @click="carrera = 'todas'">Todas</button>

        <v-menu>
          <template #activator="{ props }">
            <button v-bind="props" class="chip-tu" :class="{ on: materia }">
              {{ materia ? materia.nombre : 'Materia' }}
              <v-icon v-if="materia" icon="mdi-close" size="16" @click.stop="materia = null" />
              <v-icon v-else icon="mdi-menu-down" size="18" />
            </button>
          </template>
          <v-list density="compact" max-height="320">
            <v-list-item v-for="m in materiasDisponibles" :key="m.id" :title="m.nombre" @click="materia = m" />
          </v-list>
        </v-menu>

        <span class="mx-1" style="width: 1px; height: 22px; background: var(--borde)" />
        <button class="chip-tu" :class="{ on: modalidad === 'PRESENCIAL' }" @click="alternar('PRESENCIAL')">Presencial</button>
        <button class="chip-tu" :class="{ on: modalidad === 'VIRTUAL' }" @click="alternar('VIRTUAL')">Virtual</button>
      </div>

      <p class="resumen mt-3 mb-3">{{ resumen }}</p>
      <div v-if="filtrados.length" class="grilla">
        <TutorCard v-for="t in filtrados" :key="t.id" :tutor="t" />
      </div>
      <EmptyState v-else mascota="pensando" texto="No encontramos tutores con esos filtros." accion="Quitar filtros" @accion="limpiar" />
    </div>
  </div>
</template>

<style scoped>
.buscador {
  flex: 1;
  border: 0;
  outline: 0;
  background: transparent;
  font: inherit;
  font-size: 15px;
  color: var(--ink);
  min-width: 0;
}
.buscador::placeholder {
  color: var(--grey-light);
}
</style>
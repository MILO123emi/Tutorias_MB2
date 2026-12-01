<script setup>
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import TutorCard from '../../components/TutorCard.vue'
import EmptyState from '../../components/EmptyState.vue'

const props = defineProps({ tutores: Object, materias: Object })
const tutores = computed(() => (props.tutores?.data ?? []).map((t) => ({ ...t, carrera: t.carrera?.nombre ?? '', promedio: Number(t.promedio_calificacion ?? 0), totalCalificaciones: t.total_calificaciones })))
const materiasDisponibles = computed(() => props.materias?.data ?? [])
const buscar = ref(new URLSearchParams(window.location.search).get('buscar') ?? '')
const carrera = ref(new URLSearchParams(window.location.search).get('carrera_id') === 'todas' ? 'todas' : 'mi')
const materia = ref(materiasDisponibles.value.find((m) => String(m.id) === new URLSearchParams(window.location.search).get('materia_id')) ?? null)
const modalidad = ref(new URLSearchParams(window.location.search).get('modalidad') ?? null)
const filtrados = computed(() => tutores.value)

const resumen = computed(() => {
  const n = props.tutores?.meta?.total ?? filtrados.value.length
  return `${carrera.value === 'mi' ? MI_CARRERA : 'Todas las carreras'} · ${n} ${n === 1 ? 'tutor' : 'tutores'}`
})

const buscarDatos = () => router.get('/estudiante/explorar', { buscar: buscar.value || undefined, carrera_id: carrera.value === 'todas' ? 'todas' : undefined, materia_id: materia.value?.id, modalidad: modalidad.value }, { preserveState: true, preserveScroll: true })
const alternar = (v) => { modalidad.value = modalidad.value === v ? null : v; buscarDatos() }
const limpiar = () => {
  buscar.value = ''
  carrera.value = 'todas'
  materia.value = null
  modalidad.value = null
  buscarDatos()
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
        <input v-model="buscar" class="buscador" type="search" placeholder="Buscar tutor por nombre" @input="buscarDatos" />
      </div>
    </AppHeader>

    <div class="contenedor pagina">
      <div class="d-flex flex-wrap align-center mt-3" style="gap: 8px">
        <button class="chip-tu" :class="{ on: carrera === 'mi' }" @click="carrera = 'mi'; buscarDatos()">Mi carrera</button>
        <button class="chip-tu" :class="{ on: carrera === 'todas' }" @click="carrera = 'todas'; buscarDatos()">Todas</button>

        <v-menu>
          <template #activator="{ props }">
            <button v-bind="props" class="chip-tu" :class="{ on: materia }">
              {{ materia ? materia.nombre : 'Materia' }}
              <v-icon v-if="materia" icon="mdi-close" size="16" @click.stop="materia = null" />
              <v-icon v-else icon="mdi-menu-down" size="18" />
            </button>
          </template>
          <v-list density="compact" max-height="320">
              <v-list-item v-for="m in materiasDisponibles" :key="m.id" :title="m.nombre" @click="materia = m; buscarDatos()" />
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

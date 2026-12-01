<script setup>
import { computed } from 'vue'
import UserAvatar from './UserAvatar.vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({ tutor: { type: Object, required: true } })
const esNuevo = computed(() => props.tutor.totalCalificaciones < 3)
const materias = computed(() => props.tutor.materias.map((m) => m.nombre).join(' · '))
</script>

<template>
  <a :href="`/estudiante/tutores/${tutor.id}`" class="tu-card clic d-flex align-center pa-4" style="gap: 14px" @click.prevent="router.visit(`/estudiante/tutores/${tutor.id}`)">
    <UserAvatar :size="64" />
    <div style="flex: 1; min-width: 0">
      <div class="text-body-1 font-weight-bold text-truncate">{{ tutor.name }}</div>
      <div class="text-caption t-muted mt-1 text-truncate">{{ typeof tutor.carrera === 'string' ? tutor.carrera : tutor.carrera?.nombre }}</div>
      <div class="text-caption t-primary mt-1 text-truncate">{{ materias }}</div>
      <div class="mt-2">
        <span v-if="esNuevo" class="pill pill-sol">Nuevo</span>
        <span v-else class="d-inline-flex align-center" style="gap: 4px">
          <v-icon icon="mdi-star" size="16" color="#FFC21F" />
          <span class="text-body-2 font-weight-bold">{{ Number(tutor.promedio ?? tutor.promedio_calificacion).toFixed(1) }} ({{ tutor.totalCalificaciones ?? tutor.total_calificaciones }})</span>
        </span>
      </div>
    </div>
    <v-icon icon="mdi-chevron-right" size="22" color="#5A6478" />
  </a>
</template>

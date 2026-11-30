<script setup>
import { computed } from 'vue'
import UserAvatar from './UserAvatar.vue'

const props = defineProps({ tutor: { type: Object, required: true } })
const esNuevo = computed(() => props.tutor.totalCalificaciones < 3)
const materias = computed(() => props.tutor.materias.map((m) => m.nombre).join(' · '))
</script>

<template>
  <router-link :to="`/estudiante/tutores/${tutor.id}`" class="tu-card clic d-flex align-center pa-4" style="gap: 14px">
    <UserAvatar :size="64" />
    <div style="flex: 1; min-width: 0">
      <div class="text-body-1 font-weight-bold text-truncate">{{ tutor.name }}</div>
      <div class="text-caption t-muted mt-1 text-truncate">{{ tutor.carrera }}</div>
      <div class="text-caption t-primary mt-1 text-truncate">{{ materias }}</div>
      <div class="mt-2">
        <span v-if="esNuevo" class="pill pill-sol">Nuevo</span>
        <span v-else class="d-inline-flex align-center" style="gap: 4px">
          <v-icon icon="mdi-star" size="16" color="#FFC21F" />
          <span class="text-body-2 font-weight-bold">{{ tutor.promedio.toFixed(1) }} ({{ tutor.totalCalificaciones }})</span>
        </span>
      </div>
    </div>
    <v-icon icon="mdi-chevron-right" size="22" color="#5A6478" />
  </router-link>
</template>

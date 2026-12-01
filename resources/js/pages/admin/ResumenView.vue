<script setup>
import AppHeader from '../../components/AppHeader.vue'
import { router } from '@inertiajs/vue3'

defineProps({ fecha: String, contadores: Object, tutorias: Object })
const listas = [
  ['postulaciones_pendientes', 'Postulaciones pendientes', '/admin/postulaciones'],
  ['fotos_pendientes', 'Fotos pendientes', '/admin/fotos'],
  ['no_realizadas_sin_revisar', 'No realizadas por revisar', '/admin/no-realizadas'],
  ['eventos_sin_revisar', 'Eventos por revisar', '/admin/bitacora'],
]
</script>

<template>
  <div>
    <AppHeader title="Resumen" subtitle="Pendientes de revisión y tutorías de hoy." brand />
    <main class="contenedor pagina pt-6">
      <p class="resumen">{{ fecha }}</p>
      <section class="grilla" aria-label="Resumen de actividad">
        <article v-for="[key, label, url] in listas" :key="key" class="tu-card pa-4">
          <div class="text-caption t-muted">{{ label }}</div>
          <div class="text-h4 font-weight-bold mt-2">{{ contadores?.[key] ?? 0 }}</div>
          <v-btn class="btn-contorno mt-4" :href="url" @click.prevent="router.visit(url)">Revisar</v-btn>
        </article>
        <article v-for="key in ['tutorias_hoy']" :key="key" class="tu-card pa-4">
          <div class="text-caption t-muted">{{ ({ tutorias_hoy: 'Tutorías de hoy', no_realizadas_sin_revisar: 'No realizadas sin revisar', eventos_sin_revisar: 'Eventos por revisar' })[key] }}</div>
          <div class="text-h4 font-weight-bold mt-2">{{ contadores?.[key] ?? 0 }}</div>
        </article>
      </section>
      <h2 class="seccion mt-6">Tutorías de hoy</h2>
      <p v-if="!tutorias?.data?.length" class="resumen mt-3">No hay tutorías para hoy.</p>
      <div v-else class="grilla mt-3"><article v-for="item in tutorias.data" :key="item.id" class="tu-card pa-4">{{ item.hora_inicio }}:00 · {{ item.tema }}</article></div>
    </main>
  </div>
</template>

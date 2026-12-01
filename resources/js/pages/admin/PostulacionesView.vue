<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'

const props = defineProps({ postulaciones: Object })
const dialogo = ref(false)
const seleccionada = ref(null)
const aprobar = (id) => router.post(`/admin/postulaciones/${id}/aprobar`)
const abrirRechazo = (item) => { seleccionada.value = item; dialogo.value = true }
const rechazar = (motivo) => router.post(`/admin/postulaciones/${seleccionada.value.id}/rechazar`, { motivo }, { onSuccess: () => { dialogo.value = false } })
</script>

<template>
  <div>
    <AppHeader title="Postulaciones" subtitle="Revisá las solicitudes para dar tutorías." back="/admin" />
    <main class="contenedor pagina pt-6">
      <template v-if="postulaciones?.data?.length">
        <section class="grilla" aria-label="Postulaciones pendientes">
          <article v-for="p in postulaciones.data" :key="p.id" class="tu-card pa-4 tarjeta-revision">
            <h2 class="seccion">{{ p.postulante?.name }}</h2>
            <p class="resumen">{{ p.postulante?.email }} · {{ p.postulante?.carrera?.nombre }}</p>
            <p>{{ p.bio || 'Sin presentación.' }}</p>
            <div class="d-flex flex-wrap" style="gap: 6px"><span v-for="m in p.materias" :key="m.id" class="chip-tu chip-materia">{{ m.nombre }}</span></div>
            <div class="d-flex mt-4" style="gap: 8px">
              <v-btn class="btn-grad flex-1-1" @click="aprobar(p.id)">Aprobar</v-btn>
              <v-btn class="btn-chico rojo flex-1-1" @click="abrirRechazo(p)">Rechazar</v-btn>
            </div>
          </article>
        </section>
        <nav class="d-flex justify-center mt-5" aria-label="Páginas">
          <a v-for="link in postulaciones.links" :key="link.label" :href="link.url || undefined" class="chip-tu mx-1" :aria-current="link.active ? 'page' : undefined" @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })" v-html="link.label" />
        </nav>
      </template>
      <EmptyState v-else texto="No hay postulaciones pendientes." />
    </main>
    <MotivoDialog v-model="dialogo" titulo="Rechazar postulación" mensaje="Indicá el motivo para que la persona pueda corregir su solicitud." confirmar="Rechazar" @confirmar="rechazar" />
  </div>
</template>

<style scoped>
.tarjeta-revision { animation: aparecer .2s ease-out both; }
@keyframes aparecer { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { .tarjeta-revision { animation: none; } }
</style>

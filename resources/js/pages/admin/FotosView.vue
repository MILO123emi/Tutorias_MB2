<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import EmptyState from '../../components/EmptyState.vue'
import MotivoDialog from '../../components/MotivoDialog.vue'
import UserAvatar from '../../components/UserAvatar.vue'

defineProps({ fotos: Object })
const dialogo = ref(false)
const seleccionada = ref(null)
const rechazar = (motivo) => router.post(`/admin/fotos/${seleccionada.value.id}/rechazar`, { motivo }, { onSuccess: () => { dialogo.value = false } })
</script>

<template>
  <div>
    <AppHeader title="Fotos pendientes" subtitle="Compará la foto actual con la solicitud." back="/admin" />
    <main class="contenedor pagina pt-6">
      <section v-if="fotos?.data?.length" class="grilla" aria-label="Solicitudes de foto">
        <article v-for="f in fotos.data" :key="f.id" class="tu-card pa-4 tarjeta-revision">
          <h2 class="seccion">{{ f.usuario?.name }}</h2>
          <p class="resumen">{{ f.usuario?.email }}</p>
          <div class="d-flex align-center justify-space-around mt-4" style="gap: 12px">
            <figure><UserAvatar :size="112" :src="f.usuario?.foto_actual_url" /><figcaption class="text-caption">Actual</figcaption></figure>
            <figure><img :src="f.foto_nueva_url" alt="Foto propuesta" class="foto" /><figcaption class="text-caption">Nueva</figcaption></figure>
          </div>
          <div class="d-flex mt-4" style="gap: 8px">
            <v-btn class="btn-grad flex-1-1" @click="router.post(`/admin/fotos/${f.id}/aprobar`)">Aprobar</v-btn>
            <v-btn class="btn-chico rojo flex-1-1" @click="seleccionada = f; dialogo = true">Rechazar</v-btn>
          </div>
        </article>
      </section>
      <EmptyState v-else texto="No hay fotos pendientes de revisión." />
      <nav v-if="fotos?.links?.length" class="d-flex justify-center mt-5" aria-label="Páginas">
        <a v-for="link in fotos.links" :key="link.label" :href="link.url || undefined" class="chip-tu mx-1" :aria-current="link.active ? 'page' : undefined" @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })" v-html="link.label" />
      </nav>
    </main>
    <MotivoDialog v-model="dialogo" titulo="Rechazar foto" mensaje="Indicá por qué no se puede aprobar esta foto." confirmar="Rechazar" @confirmar="rechazar" />
  </div>
</template>

<style scoped>
.foto { width: 112px; height: 112px; object-fit: cover; border-radius: 16px; }
figure { margin: 0; text-align: center; }
.tarjeta-revision { animation: aparecer .2s ease-out both; }
@keyframes aparecer { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
@media (prefers-reduced-motion: reduce) { .tarjeta-revision { animation: none; } }
</style>

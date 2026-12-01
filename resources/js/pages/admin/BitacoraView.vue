<script setup>
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import EmptyState from '../../components/EmptyState.vue'

const props = defineProps({ eventos: Object, filtros: Object })
const form = reactive({ tipo_evento: props.filtros?.tipo_evento ?? '', entidad: props.filtros?.entidad ?? '', pendientes: props.filtros?.pendientes ?? '', desde: props.filtros?.desde ?? '', hasta: props.filtros?.hasta ?? '' })
const filtrar = () => router.get('/admin/bitacora', Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')), { preserveState: true, preserveScroll: true })
</script>

<template>
  <div>
    <AppHeader title="Bitácora" subtitle="Eventos registrados y pendientes de atención." back="/admin" />
    <main class="contenedor pagina pt-6">
      <form class="tu-card pa-4 mb-4 d-flex flex-wrap align-center" style="gap: 10px" @submit.prevent="filtrar">
        <v-text-field v-model="form.tipo_evento" label="Tipo de evento" density="compact" hide-details />
        <v-text-field v-model="form.entidad" label="Entidad" density="compact" hide-details />
        <v-select v-model="form.pendientes" label="Atención" clearable density="compact" hide-details :items="[{ title: 'Pendientes', value: '1' }, { title: 'Todos', value: '0' }]" />
        <v-text-field v-model="form.desde" type="date" label="Desde" density="compact" hide-details />
        <v-text-field v-model="form.hasta" type="date" label="Hasta" density="compact" hide-details />
        <v-btn type="submit" class="btn-contorno">Filtrar</v-btn>
      </form>
      <section v-if="eventos?.data?.length" class="grilla" aria-label="Eventos de bitácora">
        <article v-for="evento in eventos.data" :key="evento.id" class="tu-card pa-4">
          <h2 class="seccion">{{ evento.tipo_evento.replaceAll('_', ' ') }}</h2>
          <p class="resumen mt-2">{{ evento.actor?.name || 'Sistema' }} · {{ evento.entidad || 'Sin entidad' }} · #{{ evento.entidad_id || '—' }}</p>
          <p>{{ evento.detalle }}</p>
          <span v-if="evento.requiere_atencion" class="pill" :class="evento.revisado ? 'pill-verde' : 'pill-amarillo'">{{ evento.revisado ? 'Revisado' : 'Pendiente' }}</span>
        </article>
      </section>
      <EmptyState v-else texto="No hay eventos con esos filtros." />
      <nav class="d-flex justify-center mt-5" aria-label="Páginas"><a v-for="link in eventos?.links ?? []" :key="link.label" :href="link.url || undefined" class="chip-tu mx-1" :aria-current="link.active ? 'page' : undefined" @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })" v-html="link.label" /></nav>
    </main>
  </div>
</template>

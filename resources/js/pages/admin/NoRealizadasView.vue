<script setup>
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import EmptyState from '../../components/EmptyState.vue'

const props = defineProps({ noRealizadas: Object, filtros: Object })
const form = reactive({ tipo: props.filtros?.tipo ?? '', revisado: props.filtros?.revisado ?? '', desde: props.filtros?.desde ?? '', hasta: props.filtros?.hasta ?? '' })
const filtrar = () => router.get('/admin/no-realizadas', Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '')), { preserveState: true, preserveScroll: true })
</script>

<template>
  <div>
    <AppHeader title="Tutorías no realizadas" subtitle="Consultá cancelaciones, ausencias y vencimientos." back="/admin" />
    <main class="contenedor pagina pt-6">
      <form class="tu-card pa-4 mb-4 d-flex flex-wrap align-center" style="gap: 10px" @submit.prevent="filtrar">
        <v-select v-model="form.tipo" label="Tipo" clearable density="compact" hide-details :items="['CANCELADA_TUTOR', 'CANCELADA_ESTUDIANTE', 'NO_ASISTIO_ESTUDIANTE', 'NO_ASISTIO_TUTOR', 'SIN_CONFIRMAR']" />
        <v-select v-model="form.revisado" label="Revisión" clearable density="compact" hide-details :items="[{ title: 'Pendientes', value: '0' }, { title: 'Revisadas', value: '1' } ]" />
        <v-text-field v-model="form.desde" type="date" label="Desde" density="compact" hide-details />
        <v-text-field v-model="form.hasta" type="date" label="Hasta" density="compact" hide-details />
        <v-btn type="submit" class="btn-contorno">Filtrar</v-btn>
      </form>
      <section v-if="noRealizadas?.data?.length" class="grilla" aria-label="Tutorías no realizadas">
        <article v-for="item in noRealizadas.data" :key="item.id" class="tu-card pa-4">
          <div class="d-flex align-center justify-space-between" style="gap: 8px"><h2 class="seccion">{{ item.tipo.replaceAll('_', ' ') }}</h2><span class="pill" :class="item.revisado ? 'pill-verde' : 'pill-amarillo'">{{ item.revisado ? 'Revisada' : 'Pendiente' }}</span></div>
          <p class="resumen mt-2">{{ item.tutoria?.estudiante?.name }} · {{ item.tutoria?.materia?.nombre }} · {{ item.tutoria?.fecha }}</p>
          <p>{{ item.tutoria?.tema }}</p>
          <p v-if="item.motivo_para_admin" class="info-suave">{{ item.motivo_para_admin }}</p>
        </article>
      </section>
      <EmptyState v-else texto="No hay tutorías no realizadas con esos filtros." />
      <nav class="d-flex justify-center mt-5" aria-label="Páginas"><a v-for="link in noRealizadas?.links ?? []" :key="link.label" :href="link.url || undefined" class="chip-tu mx-1" :aria-current="link.active ? 'page' : undefined" @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })" v-html="link.label" /></nav>
    </main>
  </div>
</template>

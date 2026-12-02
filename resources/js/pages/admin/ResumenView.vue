<script setup>
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import GraficaPanel from "@/components/magnus/GraficaPanel.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import { router } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({ fecha: String, contadores: Object, tutorias: Object, graficas: Object, campus: Array, campusId: Number });
const campusSeleccionado = ref(props.campusId ?? null);
const filtrarCampus = (id) => router.get("/admin", id ? { campus_id: id } : {}, { preserveState: true, preserveScroll: true });
import { GraduationCap, Image, ClipboardList, History, CalendarDays } from "@lucide/vue";
const iconos = [GraduationCap, Image, ClipboardList, History];
const listas = [
  ["postulaciones_pendientes", "Postulaciones pendientes", "/admin/postulaciones"],
  ["fotos_pendientes", "Fotos pendientes", "/admin/fotos"],
  ["no_realizadas_sin_revisar", "No realizadas por revisar", "/admin/no-realizadas"],
  ["eventos_sin_revisar", "Eventos por revisar", "/admin/bitacora"],
];

import SpotlightCard from "@/components/bits/SpotlightCard.vue";
import ContadorAnimado from "@/components/magnus/ContadorAnimado.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
</script>
<template>
  <div>
    <BandaMarca
      title="Todo el campus, de un vistazo"
      subtitle="Pendientes de revisión y tutorías de hoy."
    />
    <section class="contenedor contenido-flotante pb-12">
      <section class="grid gap-4 pb-8 lg:grid-cols-2" aria-label="Gráficas del campus">
        <SelectMarca v-if="campus?.length" :model-value="campusSeleccionado" label="Campus de las gráficas" :items="campus" item-title="nombre" item-value="id" clearable @update:model-value="filtrarCampus" />
        <GraficaPanel titulo="Tutorías por estado" aria-label="Gráfica de dona de tutorías por estado" tipo="dona" :datos="graficas?.estados ?? []" />
        <GraficaPanel titulo="Tutorías por semana · últimas 8 semanas" aria-label="Tutorías por semana en las últimas ocho semanas" tipo="barra" :datos="graficas?.semanales ?? []" />
        <GraficaPanel titulo="5 materias con más tutorías" aria-label="Cinco materias con más tutorías" tipo="horizontal" :datos="graficas?.materias ?? []" />
      </section>
      <section class="kpi-grid" aria-label="Resumen de actividad">
        <SpotlightCard
          v-for="([key, label, url], index) in listas"
          :key="key"
          data-enter
          :class="{ 'kpi-pendiente': Number(contadores?.[key] ?? 0) > 0 }"
          ><a :href="url" class="flex h-full flex-col p-5" @click.prevent="router.visit(url)"
            ><component :is="iconos[index]" class="kpi-icono mb-4" :size="24" aria-hidden="true" />
            <p class="min-h-10 text-xs font-bold text-muted-foreground">{{ label }}</p>
            <ContadorAnimado :valor="Number(contadores?.[key] ?? 0)" /><span
              class="mt-4 text-xs font-bold text-primary"
              >Revisar pendientes →</span
            ></a
          ></SpotlightCard
        ><SpotlightCard
          data-enter
          :class="{ 'kpi-actividad': Number(contadores?.tutorias_hoy ?? 0) > 0 }"
          ><a href="#tutorias-hoy" class="flex h-full flex-col p-5"
            ><CalendarDays class="kpi-icono mb-4" :size="24" aria-hidden="true" />
            <p class="min-h-10 text-xs font-bold text-muted-foreground">Tutorías de hoy</p>
            <ContadorAnimado :valor="Number(contadores?.tutorias_hoy ?? 0)" /><span
              class="mt-4 text-xs font-bold text-primary"
              >Ver tutorías ↓</span
            ></a
          ></SpotlightCard
        >
      </section>
      <div class="mt-10 flex flex-wrap items-center justify-between gap-3">
        <h2 id="tutorias-hoy" class="titulo-seccion scroll-mt-20">Tutorías de hoy</h2>
        <p class="text-sm text-muted-foreground">{{ fecha }}</p>
      </div>
      <EstadoVacio
        v-if="!tutorias?.data?.length"
        mascota="feliz"
        texto="No hay tutorías para hoy."
      />
      <div v-else class="mt-5 grid gap-3">
        <article
          v-for="item in tutorias.data"
          :key="item.id"
          class="tarjeta flex items-center gap-5 p-5"
          data-enter
        >
          <span class="text-xl font-extrabold text-primary tabular-nums"
            >{{ item.hora_inicio }}:00</span
          >
          <p class="font-bold">{{ item.tema }}</p>
        </article>
      </div>
    </section>
  </div>
</template>

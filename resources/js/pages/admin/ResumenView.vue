<script setup>
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import ExportarBotones from "@/components/magnus/ExportarBotones.vue";
import FiltroFacultad from "@/components/magnus/FiltroFacultad.vue";
import GraficaPanel from "@/components/magnus/GraficaPanel.vue";
import { Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({ fecha: String, contadores: Object, tutorias: Object, graficas: Object, campus: Array, campusId: Number });
const page = usePage();
// URL no está disponible dentro de la plantilla; se lee aquí.
const facultadActual = computed(() => new URL(page.url, "http://x").searchParams.get("facultad") || undefined);
const tituloCampus = computed(() => page.props.auth?.user?.campus?.nombre ? `Campus ${page.props.auth.user.campus.nombre}, de un vistazo` : "Resumen del programa");
import { GraduationCap, Image, ClipboardList, History, CalendarDays, MessageSquareText, UsersRound } from "@lucide/vue";
const iconos = [GraduationCap, Image, ClipboardList, History, MessageSquareText];
const listas = [
  ["postulaciones_pendientes", "Postulaciones pendientes", "/admin/postulaciones"],
  ["fotos_pendientes", "Fotos pendientes", "/admin/fotos"],
  ["no_realizadas_sin_revisar", "No realizadas por revisar", "/admin/no-realizadas"],
  ["eventos_sin_revisar", "Eventos por revisar", "/admin/bitacora"],
  ["sugerencias_sin_responder", "Buzón sin responder", "/admin/buzon"],
];

import SpotlightCard from "@/components/bits/SpotlightCard.vue";
import ContadorAnimado from "@/components/magnus/ContadorAnimado.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
</script>
<template>
  <div>
    <BandaMarca
      :title="tituloCampus"
      subtitle="Pendientes de revisión y tutorías de hoy."
    />
    <section class="contenedor contenido-flotante pb-12">
      <div class="flex justify-end pb-3"><ExportarBotones tipo="resumen" :filtros="{ facultad: facultadActual }" /></div>
      <section class="grid gap-4 pb-8 lg:grid-cols-2" aria-label="Gráficas del campus">
        <GraficaPanel titulo="Tutorías por estado" aria-label="Gráfica de dona de tutorías por estado" tipo="dona" :datos="graficas?.estados ?? []" />
        <GraficaPanel titulo="Tutorías por semana · últimas 8 semanas" aria-label="Tutorías por semana en las últimas ocho semanas" tipo="barra" :datos="graficas?.semanales ?? []" />
        <GraficaPanel titulo="5 materias con más tutorías" aria-label="Cinco materias con más tutorías" tipo="horizontal" :datos="graficas?.materias ?? []" />
        <GraficaPanel titulo="Tutorías por carrera" aria-label="Gráfica de dona de tutorías por carrera del estudiante" tipo="dona" :datos="graficas?.carreras ?? []">
            <FiltroFacultad :facultades="graficas?.facultades ?? []" :propiedades="['graficas']" />
          </GraficaPanel>
      </section>
      <section class="kpi-grid" aria-label="Resumen de actividad">
        <SpotlightCard data-enter>
          <div class="flex h-full flex-col p-5">
            <GraduationCap class="kpi-icono mb-4" :size="24" aria-hidden="true" />
            <p class="text-xs font-bold text-muted-foreground">Estudiantes (sin ser tutores)</p>
            <p class="mt-1 text-xs text-muted-foreground">Los tutores se cuentan aparte.</p>
            <ContadorAnimado :valor="Number(contadores?.estudiantes_registrados ?? 0)" />
          </div>
        </SpotlightCard>
        <SpotlightCard data-enter>
          <div class="flex h-full flex-col p-5">
            <UsersRound class="kpi-icono mb-4" :size="24" aria-hidden="true" />
            <p class="min-h-10 text-xs font-bold text-muted-foreground">Tutores registrados</p>
            <ContadorAnimado :valor="Number(contadores?.tutores_registrados ?? 0)" />
          </div>
        </SpotlightCard>
        <SpotlightCard
          v-for="([key, label, url], index) in listas"
          :key="key"
          data-enter
          :class="{ 'kpi-pendiente': Number(contadores?.[key] ?? 0) > 0 }"
          ><Link :href="url" class="flex h-full flex-col p-5"
            ><component :is="iconos[index]" class="kpi-icono mb-4" :size="24" aria-hidden="true" />
            <p class="min-h-10 text-xs font-bold text-muted-foreground">{{ label }}</p>
            <ContadorAnimado :valor="Number(contadores?.[key] ?? 0)" /><span
              class="mt-4 text-xs font-bold text-primary"
              >Revisar pendientes →</span
            ></Link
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

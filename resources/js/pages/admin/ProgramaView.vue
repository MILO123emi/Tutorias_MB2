<script setup>
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import ContadorAnimado from "@/components/magnus/ContadorAnimado.vue";
import GraficaPanel from "@/components/magnus/GraficaPanel.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";

const props = defineProps({ programa: Object, comparacion: Object, campus: Array, campusId: Number, graficasCampus: Object });
const campusNombre = computed(() => props.campus?.find((sede) => sede.id === props.campusId)?.nombre ?? "Campus elegido");
const estudiantesPorCampus = computed(() => (props.comparacion?.becados_por_campus ?? []).map((sede) => ({ nombre: sede.nombre, total: sede.estudiantes })));
const tutoresPorCampus = computed(() => (props.comparacion?.becados_por_campus ?? []).map((sede) => ({ nombre: sede.nombre, total: sede.tutores })));
const elegirCampus = (id) => router.get("/admin/programa", id ? { campus_id: id } : {}, { preserveScroll: true });
const etiquetaEstado = {
  CONFIRMADA: "Confirmada", COMPLETADA: "Completada", CANCELADA_ESTUDIANTE: "Cancelada por el estudiante",
  CANCELADA_TUTOR: "Cancelada por el tutor", NO_ASISTIO_ESTUDIANTE: "El estudiante no asistió",
  NO_ASISTIO_TUTOR: "El tutor no llegó", SIN_CONFIRMAR: "Sin confirmar",
};
const seriesEstados = computed(() => (props.comparacion?.estados ?? []).map((estado) => ({ clave: estado, nombre: etiquetaEstado[estado] ?? estado })));
</script>

<template>
  <div>
    <BandaMarca title="Programa" subtitle="Consulte el comportamiento global y compare los campus." />
    <section class="contenedor pagina space-y-8 pt-6">
      <nav class="flex flex-wrap gap-3" aria-label="Secciones del programa">
        <a class="chip" href="#todo-programa">Todo el programa</a>
        <a class="chip" href="#por-campus">Por campus</a>
      </nav>

      <section id="todo-programa" class="space-y-4 scroll-mt-8" aria-labelledby="titulo-programa">
        <div><h2 id="titulo-programa" class="titulo-seccion">Todo el programa</h2><p class="text-sm text-muted-foreground">Datos sumados de todos los campus.</p></div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div class="tarjeta p-5">
            <p class="text-sm font-bold text-muted-foreground">Estudiantes (sin ser tutores)</p>
            <p class="mt-1 text-xs text-muted-foreground">Los tutores se cuentan aparte.</p>
            <ContadorAnimado :valor="Number(comparacion?.totales?.estudiantes ?? 0)" />
          </div>
          <div class="tarjeta p-5">
            <p class="text-sm font-bold text-muted-foreground">Tutores registrados</p>
            <ContadorAnimado :valor="Number(comparacion?.totales?.tutores ?? 0)" />
          </div>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
          <GraficaPanel titulo="Tutorías por estado · todos los campus" aria-label="Tutorías por estado de todos los campus" tipo="dona" :datos="programa?.estados ?? []" />
          <GraficaPanel titulo="Tutorías por semana · últimas 8 semanas" aria-label="Tutorías semanales de todos los campus" tipo="barra" :datos="programa?.semanales ?? []" />
          <GraficaPanel titulo="5 materias con más tutorías" aria-label="Materias con más tutorías en todos los campus" tipo="horizontal" :datos="programa?.materias ?? []" />
        </div>
      </section>

      <section id="por-campus" class="space-y-4 scroll-mt-8" aria-labelledby="titulo-comparacion">
        <div><h2 id="titulo-comparacion" class="titulo-seccion">Por campus</h2><p class="text-sm text-muted-foreground">Compare tutorías, no realizadas y calificaciones.</p></div>
        <div class="grid gap-4 lg:grid-cols-2">
          <GraficaPanel titulo="Estudiantes registrados por campus" aria-label="Estudiantes registrados por campus" tipo="horizontal" :datos="estudiantesPorCampus" />
          <GraficaPanel titulo="Tutores registrados por campus" aria-label="Tutores registrados por campus" tipo="horizontal" :datos="tutoresPorCampus" />
          <GraficaPanel titulo="Tutorías por campus y estado" aria-label="Comparación de tutorías agrupadas por campus y estado" tipo="agrupadas" :datos="comparacion?.tutorias ?? []" :series="seriesEstados" />
          <GraficaPanel titulo="Tasa de tutorías no realizadas por campus" aria-label="Tasa porcentual de tutorías no realizadas por campus" sufijo="%" tipo="horizontal" :datos="comparacion?.noRealizadas ?? []" />
          <GraficaPanel titulo="Promedio de estrellas por campus" aria-label="Promedio de estrellas por campus" sufijo=" / 5" tipo="horizontal" :datos="comparacion?.estrellas ?? []" />
        </div>
        <div class="tarjeta p-5">
          <SelectMarca :model-value="campusId" label="Ver gráficas de Resumen para un campus" :items="campus" item-title="nombre" item-value="id" @update:model-value="elegirCampus" />
          <h3 class="titulo-seccion mt-4">Campus {{ campusNombre }}</h3>
          <div class="mt-4 grid gap-4 lg:grid-cols-2">
            <GraficaPanel titulo="Tutorías por estado" aria-label="Tutorías por estado en el campus elegido" tipo="dona" :datos="graficasCampus?.estados ?? []" />
            <GraficaPanel titulo="Tutorías por semana · últimas 8 semanas" aria-label="Tutorías semanales en el campus elegido" tipo="barra" :datos="graficasCampus?.semanales ?? []" />
            <GraficaPanel titulo="5 materias con más tutorías" aria-label="Materias más tutoradas en el campus elegido" tipo="horizontal" :datos="graficasCampus?.materias ?? []" />
          </div>
        </div>
      </section>
    </section>
  </div>
</template>

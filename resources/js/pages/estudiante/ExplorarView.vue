<script setup>
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import TutorCard from "../../components/TutorCard.vue";
import EmptyState from "../../components/EmptyState.vue";

const props = defineProps({ tutores: Object, materias: Object });
const tutores = computed(() =>
  (props.tutores?.data ?? []).map((t) => ({
    ...t,
    carrera: t.carrera?.nombre ?? "",
    promedio: Number(t.promedio_calificacion ?? 0),
    totalCalificaciones: t.total_calificaciones,
  })),
);
const page = usePage();
// Con "Mi carrera" solo se ofrecen las materias de la carrera del estudiante.
const materiasDisponibles = computed(() => {
  const todas = props.materias?.data ?? [];
  const miCarrera = page.props.auth?.user?.carrera_id;
  return carrera.value === "mi" && miCarrera ? todas.filter((m) => m.carrera_id === miCarrera) : todas;
});
const filtros = new URL(page.url, "http://x").searchParams;
const buscar = ref(filtros.get("buscar") ?? "");
const carrera = ref(
  filtros.get("carrera_id") === "todas" ? "todas" : "mi",
);
const materia = ref(
  materiasDisponibles.value.find(
    (m) => String(m.id) === filtros.get("materia_id"),
  ) ?? null,
);
const modalidad = ref(filtros.get("modalidad") ?? null);
const filtrados = computed(() => tutores.value);

const resumen = computed(() => {
  const n = props.tutores?.meta?.total ?? filtrados.value.length;
  return `${carrera.value === "mi" ? "Mi carrera" : "Todas las carreras"} · ${n} ${n === 1 ? "tutor" : "tutores"}`;
});

const buscarDatos = () =>
  router.get(
    "/estudiante/explorar",
    {
      buscar: buscar.value || undefined,
      carrera_id: carrera.value === "todas" ? "todas" : undefined,
      materia_id: materia.value?.id,
      modalidad: modalidad.value,
    },
    { preserveState: true, preserveScroll: true },
  );
const alternar = (v) => {
  modalidad.value = modalidad.value === v ? null : v;
  buscarDatos();
};
const limpiar = () => {
  buscar.value = "";
  carrera.value = "todas";
  materia.value = null;
  modalidad.value = null;
  buscarDatos();
};
import { Search } from "@lucide/vue";

import BuscadorMateria from "@/components/magnus/BuscadorMateria.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
</script>

<template>
  <div>
    <BandaMarca title="Encuentre su próximo tutor" subtitle="Un poco de apoyo hace la diferencia.">
      <div class="tarjeta flex items-center gap-3 px-5 py-2">
        <Search :size="22" class="text-primary" /><label for="buscar-tutor" class="sr-only"
          >Buscar tutor por nombre</label
        ><input
          id="buscar-tutor"
          v-model="buscar"
          class="min-h-12 min-w-0 flex-1 bg-transparent text-foreground outline-none"
          type="search"
          placeholder="¿Con quién desea aprender?"
          @input="buscarDatos"
        />
      </div>
    </BandaMarca>
    <div class="contenedor pagina">
      <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
        <div role="group" aria-label="Carrera" class="inline-flex gap-3">
          <button
            class="chip"
            :class="{ on: carrera === 'mi' }"
            :aria-pressed="carrera === 'mi'"
            @click="
              carrera = 'mi';
              buscarDatos();
            "
          >
            Mi carrera</button
          ><button
            class="chip"
            :class="{ on: carrera === 'todas' }"
            :aria-pressed="carrera === 'todas'"
            @click="
              carrera = 'todas';
              buscarDatos();
            "
          >
            Todas las carreras</button
          >
        </div>
        <BuscadorMateria
          v-model="materia"
          class="w-full sm:max-w-sm"
          :materias="materiasDisponibles"
          @update:model-value="buscarDatos"
        />
        <div role="group" aria-label="Modalidad" class="inline-flex gap-3">
          <button
            class="chip"
            :class="{ on: modalidad === 'PRESENCIAL' }"
            :aria-pressed="modalidad === 'PRESENCIAL'"
            @click="alternar('PRESENCIAL')"
          >
            Presencial</button
          ><button
            class="chip"
            :class="{ on: modalidad === 'VIRTUAL' }"
            :aria-pressed="modalidad === 'VIRTUAL'"
            @click="alternar('VIRTUAL')"
          >
            Virtual
          </button>
        </div>
      </div>
      <p class="my-6 text-sm text-muted-foreground" aria-live="polite">{{ resumen }}</p>
      <CargaLista>
        <ListaAnimada v-if="filtrados.length" tag="div" class="grilla">
          <TutorCard
            v-for="(t, index) in filtrados"
            :data-index="index"
            :key="t.id"
            :tutor="t"
            data-enter
          />
        </ListaAnimada>
        <EmptyState
          v-if="!filtrados.length"
          mascota="pensando"
          texto="No encontramos tutores con esos filtros."
          accion="Quitar filtros"
          @accion="limpiar"
        />
      </CargaLista>
    </div>
  </div>
</template>

<style scoped>
.select-chip :deep([data-slot="select-trigger"]) {
  min-height: 44px;
  height: 44px;
  border: 1px solid var(--input);
  border-radius: 100px;
  background: var(--card);
  color: var(--muted-foreground);
  padding: 9px 16px;
  font-size: 13px;
  font-weight: 700;
}
</style>

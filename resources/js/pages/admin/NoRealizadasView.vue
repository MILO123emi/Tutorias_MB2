<script setup>
import { computed, reactive, ref, watch } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import GraficaPanel from "@/components/magnus/GraficaPanel.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import EmptyState from "../../components/EmptyState.vue";
import CitarDialog from "../../components/CitarDialog.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";

const props = defineProps({ noRealizadas: Object, resumen: Object, filtros: Object, graficas: Object, campus: Array, campusId: Number });

const GRUPOS = [
  { valor: "", texto: "Todas" },
  { valor: "tutor", texto: "Tutor" },
  { valor: "estudiante", texto: "Estudiante" },
  { valor: "inasistencia", texto: "Inasistencia" },
];

const TIPOS = {
  CANCELADA_TUTOR: ["Cancelada por el tutor", "pill-rojo"],
  CANCELADA_ESTUDIANTE: ["Cancelada por el estudiante", "pill-rojo"],
  NO_ASISTIO_ESTUDIANTE: ["No asistió el estudiante", "pill-rojo"],
  NO_ASISTIO_TUTOR: ["No asistió el tutor", "pill-rojo"],
  SIN_CONFIRMAR: ["Sin confirmar", "pill-amarillo"],
};

const form = reactive({
  grupo: props.filtros?.grupo ?? "",
  revisado: props.filtros?.revisado ?? "",
  desde: props.filtros?.desde ?? "",
  hasta: props.filtros?.hasta ?? "",
  // Las opciones del selector usan id como texto; "todos" es la vista de todos los campus.
  campus_id: props.campus?.length ? (props.campusId == null ? "todos" : String(props.campusId)) : "",
});
const campusOpciones = [
  { nombre: "Todos los campus", id: "todos" },
  ...(props.campus ?? []).map((sede) => ({ ...sede, id: String(sede.id) })),
];
const tituloSeccion = computed(() => !props.campus?.length
  ? "Tutorías no realizadas"
  : props.campusId === null || props.campusId === undefined
    ? "Tutorías no realizadas · Todos los campus"
    : `Tutorías no realizadas · Campus ${props.campus.find((sede) => sede.id === props.campusId)?.nombre ?? "seleccionado"}`);

const filtrar = () =>
  router.get(
    "/admin/no-realizadas",
    Object.fromEntries(Object.entries(form).filter(([, value]) => value !== "")),
    { preserveState: true, preserveScroll: true },
  );

// Cambiar de campus recarga las gráficas y los casos.
watch(() => form.campus_id, (nuevo, anterior) => {
  if (nuevo && nuevo !== anterior) filtrar();
});

const elegirGrupo = (valor) => {
  form.grupo = valor;
  filtrar();
};

// Texto tipo "Vie 30/10 14:00 · Cálculo I"
const titulo = (item) => {
  const t = item.tutoria;
  if (!t?.fecha) return "Tutoría";
  const fecha = new Date(`${t.fecha}T00:00:00`);
  const dia = fecha.toLocaleDateString("es-HN", { weekday: "short" }).replace(".", "");
  const dm = fecha.toLocaleDateString("es-HN", { day: "2-digit", month: "2-digit" });
  const hora = String(t.hora_inicio ?? 0).padStart(2, "0");
  return `${dia} ${dm} ${hora}:00 · ${t.materia?.nombre ?? ""}`;
};

// A quien se cita: la parte responsable según el tipo de caso.
const responsable = (item) =>
  item.tipo.endsWith("_ESTUDIANTE") ? item.tutoria?.estudiante : item.tutoria?.tutor;

const revisar = (item) => router.post(`/admin/no-realizadas/${item.id}/revisar`, {}, { preserveScroll: true });

const dialogo = ref(false);
const seleccionada = ref(null);
const abrirCitacion = (item) => {
  seleccionada.value = item;
  dialogo.value = true;
};
</script>

<template>
  <div>
    <BandaMarca
      :title="tituloSeccion"
      subtitle="Consulte cancelaciones, ausencias y vencimientos."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <section class="grid gap-4 pb-6 lg:grid-cols-2" aria-label="Gráficas de tutorías no realizadas">
        <SelectMarca v-if="campus?.length" v-model="form.campus_id" label="Campus de las gráficas y los casos" :items="campusOpciones" item-title="nombre" item-value="id" />
        <GraficaPanel titulo="Tutorías no realizadas por tipo" aria-label="Tutorías no realizadas agrupadas por tipo" tipo="dona" :datos="graficas?.tipos ?? []" />
        <GraficaPanel titulo="Tutorías no realizadas por semana · últimas 8 semanas" aria-label="Tutorías no realizadas por semana en las últimas ocho semanas" tipo="barra" :datos="graficas?.semanales ?? []" />
      </section>
      <div class="flex flex-wrap mb-4" style="gap: 8px" role="group" aria-label="Filtrar por tipo">
        <button
          v-for="g in GRUPOS"
          :key="g.valor"
          type="button"
          class="chip"
          :class="{ on: form.grupo === g.valor }"
          :aria-pressed="form.grupo === g.valor"
          @click="elegirGrupo(g.valor)"
        >
          {{ g.texto }}
        </button>
      </div>

      <div v-if="resumen" class="tarjeta p-5 mb-6" style="background: var(--azul-oscuro); color: #fff">
        <p class="font-bold">{{ resumen.total }} en el período</p>
        <p class="text-sm" style="opacity: 0.85">
          Tutor {{ resumen.tutor }} · Estudiantes {{ resumen.estudiante }} · Inasistencias
          {{ resumen.inasistencia }} · Sin confirmar {{ resumen.sin_confirmar }}
        </p>
      </div>

      <form class="tarjeta filtros p-5 mb-6" @submit.prevent="filtrar">
        <SelectMarca
          v-model="form.revisado"
          label="Revisión"
          clearable todos="Todos los casos"
          :items="[
            { title: 'Pendientes', value: '0' },
            { title: 'Revisadas', value: '1' },
          ]"
        />
        <CampoMarca v-model="form.desde" type="date" label="Desde" />
        <CampoMarca v-model="form.hasta" type="date" label="Hasta" />
        <BotonMarca type="submit" variante="contorno">Filtrar</BotonMarca>
      </form>

      <CargaLista>
        <ListaAnimada tag="section" class="grilla" aria-label="Tutorías no realizadas">
          <article
            v-for="(item, index) in noRealizadas?.data ?? []"
            :data-index="index"
            :key="item.id"
            class="tarjeta p-5"
            data-enter
          >
            <h2 class="titulo-seccion">{{ titulo(item) }}</h2>
            <div class="flex flex-wrap mt-2" style="gap: 6px">
              <span class="pill whitespace-nowrap" :class="(TIPOS[item.tipo] ?? [item.tipo, 'pill-gris'])[1]">{{
                (TIPOS[item.tipo] ?? [item.tipo])[0]
              }}</span>
              <EstadoPill :estado="item.revisado ? 'REVISADA' : 'PENDIENTE'" />
            </div>
            <p class="text-sm text-muted-foreground mt-3">
              Tutor: {{ item.tutoria?.tutor?.name }} · Estudiante:
              {{ item.tutoria?.estudiante?.name }}
            </p>
            <p v-if="item.categoria_motivo" class="text-sm mt-2">
              <strong>Categoría:</strong> {{ item.categoria_motivo }}
            </p>
            <p v-if="item.motivo_para_admin" class="info-suave mt-3">
              <strong>Motivo para Bienestar:</strong> {{ item.motivo_para_admin }}
            </p>
            <p v-if="item.motivo_para_contraparte" class="info-suave mt-3">
              <strong>Motivo para la otra parte:</strong> {{ item.motivo_para_contraparte }}
            </p>
            <div class="flex flex-wrap mt-4" style="gap: 8px">
              <BotonMarca v-if="!item.revisado" @click="revisar(item)">Marcar revisado</BotonMarca>
              <BotonMarca
                v-if="responsable(item)"
                variante="contorno"
                @click="abrirCitacion(item)"
                >Citar a {{ responsable(item).name }}</BotonMarca
              >
            </div>
          </article>
        </ListaAnimada>
        <EmptyState
          v-if="!noRealizadas?.data?.length"
          texto="No hay tutorías no realizadas con esos filtros."
        />
        <PaginacionPanel :links="noRealizadas?.meta?.links" />
      </CargaLista>
    </section>

    <CitarDialog
      v-model="dialogo"
      :citado="seleccionada ? responsable(seleccionada) : null"
      :tutoria-id="seleccionada?.tutoria?.id"
    />
  </div>
</template>

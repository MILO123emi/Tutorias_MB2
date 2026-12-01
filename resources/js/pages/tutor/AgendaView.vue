<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import TutoriaCard from "../../components/TutoriaCard.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";

const props = defineProps({ tutorias: Object, tipo: String });
const tab = computed(() => props.tipo || "hoy");
const tutorias = computed(() =>
  (props.tutorias?.data ?? []).map((t) => ({
    ...t,
    proxima: t.estado === "CONFIRMADA",
    estudiante: { nombre: t.estudiante?.name, carrera: "" },
    materia: t.materia?.nombre,
    horaInicio: t.hora_inicio,
    horaFin: t.hora_fin,
    lugar: t.lugar_o_enlace,
    nota: t.descripcion,
  })),
);
const lista = computed(() => tutorias.value);
const cambiarTab = (tipo) =>
  router.get("/tutor/agenda", { tipo }, { preserveState: true, preserveScroll: true });
const resumen = computed(() => {
  const n = lista.value.length;
  if (!n) return "";
  if (tab.value === "hoy") return `${n} ${n === 1 ? "tutoría para hoy" : "tutorías para hoy"}`;
  return tab.value === "proximas"
    ? `${n} ${n === 1 ? "tutoría confirmada" : "tutorías confirmadas"}`
    : `${n} ${n === 1 ? "tutoría en el historial" : "tutorías en el historial"}`;
});

// Cancelar y reportar inasistencia piden un motivo
const dialogo = ref({ abierto: false, tipo: "", tutoria: null });
const abrir = (tipo, tutoria) => (dialogo.value = { abierto: true, tipo, tutoria });

const textos = computed(() =>
  dialogo.value.tipo === "cancelar"
    ? {
        titulo: "Cancelar tutoría",
        mensaje: "El estudiante recibirá el motivo y la hora quedará libre.",
        boton: "Cancelar tutoría",
      }
    : {
        titulo: "Reportar inasistencia",
        mensaje: "Contá qué pasó. Bienestar revisará el reporte.",
        boton: "Enviar reporte",
      },
);

const snack = ref({ abierto: false, texto: "" });
const confirmar = (motivo) => {
  const t = dialogo.value.tutoria;
  if (!t) return;
  const cancelar = dialogo.value.tipo === "cancelar";
  router.post(
    `/tutorias/${t.id}/${cancelar ? "cancelar" : "inasistencia"}`,
    { motivo },
    {
      preserveScroll: true,
      onError: (errors) => {
        snack.value = { abierto: true, texto: errors.general || "No se pudo completar la acción." };
      },
    },
  );
};
const confirmarAsistencia = (tutoria) =>
  router.post(
    `/tutorias/${tutoria.id}/asistencia`,
    {},
    {
      preserveScroll: true,
      onError: (errors) => {
        snack.value = {
          abierto: true,
          texto: errors.general || "No se pudo confirmar la asistencia.",
        };
      },
    },
  );
import Aviso from "@/components/magnus/Aviso.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
</script>

<template>
  <div>
    <BandaMarca title="Agenda" subtitle="Las tutorías que vas a dar." brand>
      <div class="tab-bar max-w-lg" style="--tabs: 3">
        <span
          class="tab-indicator"
          :style="{
            transform: `translateX(${['hoy', 'proximas', 'historial'].indexOf(tab) * 100}%)`,
          }"
          aria-hidden="true"
        /><button :aria-pressed="tab === 'hoy'" @click="cambiarTab('hoy')">Hoy</button
        ><button :aria-pressed="tab === 'proximas'" @click="cambiarTab('proximas')">Próximas</button
        ><button :aria-pressed="tab === 'historial'" @click="cambiarTab('historial')">
          Historial
        </button>
      </div>
    </BandaMarca>

    <div class="contenedor pagina">
      <p v-if="resumen" class="text-sm text-muted-foreground mt-4 mb-3">{{ resumen }}</p>
      <CargaLista>
        <ListaAnimada v-if="lista.length" tag="div" class="agenda-timeline mt-6">
          <TutoriaCard
            v-for="(t, index) in lista"
            :data-index="index"
            :key="t.id"
            data-enter
            :tutoria="t"
            @cancelar="abrir('cancelar', $event)"
            @reportar="abrir('reportar', $event)"
            @asistencia="confirmarAsistencia"
          />
        </ListaAnimada>
        <EmptyState
          :class="{ 'vacio-compacto mt-6': tab === 'hoy' }"
          :accion="tab === 'hoy' ? 'Ver próximas tutorías' : undefined"
          @accion="cambiarTab('proximas')"
          :mascota="tab === 'historial' ? 'libros' : 'feliz'"
          v-if="!lista.length"
          :texto="
            tab === 'hoy'
              ? 'No tenés tutorías para hoy.'
              : tab === 'proximas'
                ? 'No tenés tutorías próximas.'
                : 'Todavía no tenés tutorías en el historial.'
          "
        />
      </CargaLista>
    </div>

    <MotivoDialog
      v-model="dialogo.abierto"
      :titulo="textos.titulo"
      :mensaje="textos.mensaje"
      :confirmar="textos.boton"
      @confirmar="confirmar"
    />
    <Aviso v-model="snack.abierto" timeout="2500">{{ snack.texto }}</Aviso>
  </div>
</template>

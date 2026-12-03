<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import MiTutoriaCard from "../../components/MiTutoriaCard.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";
import CalificarDialog from "../../components/CalificarDialog.vue";

const props = defineProps({ tutorias: Object, tipo: String });
const tutorias = computed(() => props.tutorias?.data ?? []);

// Reloj propio para que "Cancelar" pase a "Reportar inasistencia" cuando empieza la tutoría.
const ahora = ref(Date.now());
let reloj;
onMounted(() => {
  reloj = setInterval(() => (ahora.value = Date.now()), 60_000);
});
onBeforeUnmount(() => clearInterval(reloj));

const tab = computed(() => props.tipo || "proximas");

// La API separa así: próximas = CONFIRMADA; historial = todo lo demás (más reciente primero).
const lista = computed(() => {
  return tutorias.value;
});

const porCalificar = computed(
  () => tutorias.value.filter((t) => t.estado === "COMPLETADA" && !t.calificada).length,
);
const resumen = computed(() => {
  const n = lista.value.length;
  if (!n) return "";
  return tab.value === "proximas"
    ? `${n} ${n === 1 ? "tutoría confirmada" : "tutorías confirmadas"}`
    : `${n} ${n === 1 ? "tutoría en el historial" : "tutorías en el historial"}`;
});

const snack = ref({ abierto: false, texto: "", error: false });
const avisar = (texto, error = false) => (snack.value = { abierto: true, texto, error });

// ── Cancelar / reportar inasistencia (piden un motivo) ──
const dialogo = ref({ abierto: false, tipo: "", tutoria: null });
const abrir = (tipo, tutoria) => (dialogo.value = { abierto: true, tipo, tutoria });

const textos = computed(() =>
  dialogo.value.tipo === "cancelar"
    ? {
        titulo: "Cancelar tutoría",
        mensaje: "El tutor recibirá un aviso y la hora quedará libre.",
        boton: "Cancelar tutoría",
      }
    : {
        titulo: "Reportar inasistencia",
        mensaje: "Contá qué pasó. Bienestar revisará el reporte.",
        boton: "Enviar reporte",
      },
);

const confirmarMotivo = (motivo) => {
  const t = dialogo.value.tutoria;
  if (!t) return;
  const cancelar = dialogo.value.tipo === "cancelar";
  router.post(
    `/tutorias/${t.id}/${cancelar ? "cancelar" : "inasistencia"}`,
    { motivo },
    {
      preserveScroll: true,
      onError: (errors) => avisar(errors.general || "No se pudo completar la acción.", true),
    },
  );
};

// ── Calificar ──
const calificando = ref({ abierto: false, tutoria: null });
const abrirCalificar = (tutoria, modoConfirmacion = false) => (calificando.value = { abierto: true, tutoria, modoConfirmacion });

const confirmarCalificacion = ({ puntuacion, comentario }) => {
  const t = calificando.value.tutoria;
  if (!t) return;
  const confirmarAsistencia = calificando.value.modoConfirmacion;
  router.post(
    `/tutorias/${t.id}/${confirmarAsistencia ? "asistencia" : "calificar"}`,
    { puntuacion, comentario },
    {
      preserveScroll: true,
      onError: (errors) => avisar(errors.general || "No se pudo guardar la calificación.", true),
    },
  );
};
const cambiarTab = (tipo) =>
  router.get("/estudiante/mis-tutorias", { tipo }, { preserveState: true, preserveScroll: true });
import Aviso from "@/components/magnus/Aviso.vue";
import { ChevronRight, GraduationCap } from "@lucide/vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
</script>

<template>
  <div>
    <BandaMarca
      title="Mis tutorías"
      subtitle="Seguí tus tutorías y calificá las que ya tuviste."
      brand
    >
      <div class="tab-bar max-w-lg" style="--tabs: 2">
        <span
          class="tab-indicator"
          :style="{ transform: `translateX(${['proximas', 'historial'].indexOf(tab) * 100}%)` }"
          aria-hidden="true"
        /><button :aria-pressed="tab === 'proximas'" @click="cambiarTab('proximas')">
          Próximas</button
        ><button :aria-pressed="tab === 'historial'" @click="cambiarTab('historial')">
          Historial <span v-if="porCalificar" class="ml-1 pill pill-azul">{{ porCalificar }}</span>
        </button>
      </div>
    </BandaMarca>

    <div class="contenedor pagina">
      <p v-if="resumen" class="text-sm text-muted-foreground mt-4 mb-3">{{ resumen }}</p>
      <CargaLista>
        <ListaAnimada v-if="lista.length" tag="div" class="grilla mt-2">
          <MiTutoriaCard
            v-for="(t, index) in lista"
            :data-index="index"
            :key="t.id"
            data-enter
            :tutoria="t"
            :ahora="ahora"
            @cancelar="abrir('cancelar', $event)"
            @reportar="abrir('reportar', $event)"
      @asistencia="abrirCalificar($event, true)"
            @calificar="abrirCalificar"
          />
        </ListaAnimada>
        <EmptyState
          class="vacio-compacto mt-6"
          :mascota="tab === 'historial' ? 'libros' : 'feliz'"
          v-if="!lista.length"
          :texto="
            tab === 'proximas'
              ? 'No tenés tutorías próximas.'
              : 'Todavía no tenés tutorías en el historial.'
          "
          :accion="tab === 'proximas' ? 'Buscar un tutor' : undefined"
          @accion="router.visit('/estudiante/explorar')"
        />
      </CargaLista>

      <!-- Entrada a la postulación como tutor -->
      <a
        class="tarjeta cursor-pointer flex items-center p-5 mt-6"
        style="gap: 14px"
        href="/estudiante/postulacion"
        @click.prevent="router.visit('/estudiante/postulacion')"
      >
        <GraduationCap size="32" />
        <div style="flex: 1; min-width: 0">
          <div class="text-base font-bold">¿Querés dar tutorías?</div>
          <div class="text-xs text-muted-foreground mt-1">
            Postulate como tutor y ayudá a otros estudiantes de tu carrera.
          </div>
        </div>
        <ChevronRight size="22" />
      </a>
    </div>

    <MotivoDialog
      v-model="dialogo.abierto"
      :titulo="textos.titulo"
      :mensaje="textos.mensaje"
      :confirmar="textos.boton"
      @confirmar="confirmarMotivo"
    />
    <CalificarDialog
      v-model="calificando.abierto"
      :tutor="calificando.tutoria?.tutor.name"
      :modo-confirmacion="calificando.modoConfirmacion"
      @confirmar="confirmarCalificacion"
    />
    <Aviso :error="snack.error" v-model="snack.abierto" timeout="2800">{{ snack.texto }}</Aviso>
  </div>
</template>

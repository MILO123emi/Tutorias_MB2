<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { nextTick, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import CitarDialog from "@/components/CitarDialog.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import UserAvatar from "@/components/UserAvatar.vue";
import { ESTADOS, nombreCategoria } from "@/lib/buzon";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({ sugerencias: Object, estado: String, tipo: String });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const tomando = ref(null);
const estados = [
  { value: "ABIERTA", title: "Nuevas" },
  { value: "EN_REVISION", title: "En revisión" },
  { value: "CERRADA", title: "Respondidas" },
];
const tipos = [
  { value: "SUGERENCIA", title: "Sugerencias" },
  { value: "QUEJA", title: "Quejas" },
];

const seleccionada = ref(null);
const form = useForm({ respuesta: "" });
const citar = ref({ abierto: false, citado: null, tutoriaId: null });
let botonOrigen;

function filtrar(cambios) {
  // Se conservan la búsqueda y el orden de la URL.
  const actual = Object.fromEntries(new URL(page.url, "http://x").searchParams);
  delete actual.page;
  const filtros = { ...actual, estado: props.estado, tipo: props.tipo, ...cambios };
  router.get("/admin/buzon", Object.fromEntries(Object.entries(filtros).filter(([, v]) => v)), { preserveScroll: true });
}

function tomar(id) {
  router.post(`/admin/buzon/${id}/tomar`, {}, { preserveScroll: true, onStart: () => (tomando.value = id), onFinish: () => (tomando.value = null) });
}

function abrirRespuesta(sugerencia, evento) {
  botonOrigen = evento.currentTarget;
  form.reset();
  form.clearErrors();
  seleccionada.value = sugerencia;
}

async function cerrarRespuesta() {
  seleccionada.value = null;
  await nextTick();
  if (botonOrigen?.isConnected) botonOrigen.focus();
  else document.getElementById("contenido")?.focus();
}

function responder() {
  form.post(`/admin/buzon/${seleccionada.value.id}/responder`, {
    preserveScroll: true,
    onSuccess: cerrarRespuesta,
    onError: (errors) => { if (errors.general) cerrarRespuesta(); },
  });
}

function abrirCita(persona, tutoriaId = null) {
  citar.value = { abierto: true, citado: persona, tutoriaId };
}

// La otra persona de la tutoría ligada (la que no escribió).
function contraparte(s) {
  if (!s.tutoria || !s.autor) return null;
  return s.tutoria.tutor?.id === s.autor.id ? s.tutoria.estudiante : s.tutoria.tutor;
}

const fecha = (iso) => new Date(iso).toLocaleString("es-HN", { timeZone: "America/Tegucigalpa", dateStyle: "medium", timeStyle: "short" });
</script>

<template>
  <BandaMarca title="Buzón de sugerencias" subtitle="Lea y responda lo que envían estudiantes y tutores de su campus." />
  <section class="contenedor pagina pt-6">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
      <nav aria-label="Estado del envío" class="flex flex-wrap gap-2">
        <BotonMarca v-for="tab in estados" :key="tab.value" :aria-pressed="tab.value === estado" :variante="tab.value === estado ? 'primario' : 'contorno'" @click="filtrar({ estado: tab.value })">
          {{ tab.title }}
        </BotonMarca>
      </nav>
      <div class="flex flex-wrap gap-3">
        <SelectMarca label="Tipo" :items="tipos" clearable todos="Todos los tipos" :model-value="tipo" @update:model-value="filtrar({ tipo: $event })" />
      </div>
    </div>
    <p v-if="page.props.errors?.general" role="alert" class="campo-error mb-4">{{ page.props.errors.general }}</p>
    <FiltroLista
      :buscar="lista.buscar.value"
      :orden="lista.orden.value"
      etiqueta="Buscar en el buzón"
      placeholder="Buscar por asunto, texto o autor"
      :opciones="[{ title: 'Más recientes', value: 'desc' }, { title: 'Más antiguos', value: 'asc' }]"
      @buscar="lista.alEscribir"
      @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
    />
    <p class="mb-4 font-semibold" aria-live="polite">{{ sugerencias.meta?.total || 0 }} {{ sugerencias.meta?.total === 1 ? "envío" : "envíos" }}</p>
    <section v-if="sugerencias.data.length" class="grilla" aria-label="Envíos del buzón">
      <article v-for="s in sugerencias.data" :key="s.id" class="tarjeta flex min-w-0 flex-col p-5" data-enter>
        <div class="flex items-center gap-3">
          <UserAvatar :size="48" :src="s.autor.foto_url" :nombre="s.autor.name" />
          <div class="min-w-0 break-words">
            <p class="font-bold">{{ s.autor.name }} <span v-if="s.autor.es_tutor" class="pill pill-azul ml-1">Tutor</span></p>
            <p class="text-xs text-muted-foreground">Cuenta {{ s.autor.numero_cuenta || "sin número" }} · {{ s.autor.campus?.nombre || "Sin campus" }} · {{ s.autor.carrera?.nombre || "Sin carrera" }}</p>
          </div>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
          <span class="pill" :class="s.tipo === 'QUEJA' ? 'pill-rojo' : 'pill-azul'">{{ s.tipo === "QUEJA" ? "Queja" : "Sugerencia" }}</span>
          <span class="pill" :class="ESTADOS[s.estado]?.clase">{{ ESTADOS[s.estado]?.texto }}</span>
          <span class="text-xs text-muted-foreground">{{ nombreCategoria(s.categoria) }}</span>
        </div>
        <h2 class="mt-3 break-words font-bold">{{ s.asunto }}</h2>
        <p class="mt-1 whitespace-pre-line break-words text-sm">{{ s.descripcion }}</p>
        <p v-if="s.tutoria" class="info-suave mt-3">
          Tutoría de {{ s.tutoria.materia }} del {{ s.tutoria.fecha.split("-").reverse().join("/") }}. Tutor: {{ s.tutoria.tutor?.name }}. Estudiante: {{ s.tutoria.estudiante?.name }}.
        </p>
        <time class="mt-3 text-xs text-muted-foreground" :datetime="s.created_at">Enviado el {{ fecha(s.created_at) }}</time>
        <p v-if="s.estado === 'EN_REVISION' && s.atendida_por" class="mt-1 text-xs text-muted-foreground">En revisión por {{ s.atendida_por.name }}</p>
        <div v-if="s.respuesta" class="respuesta-buzon mt-4">
          <p class="text-xs font-bold uppercase tracking-wide">Respuesta de {{ s.atendida_por?.name || "la administración" }}</p>
          <p class="mt-1 whitespace-pre-line break-words">{{ s.respuesta }}</p>
        </div>
        <div v-if="s.estado !== 'CERRADA'" class="mt-auto flex flex-wrap gap-2 pt-4">
          <BotonMarca @click="abrirRespuesta(s, $event)">Responder</BotonMarca>
          <BotonMarca v-if="s.estado === 'ABIERTA'" variante="contorno" :cargando="tomando === s.id" @click="tomar(s.id)">Tomar en revisión</BotonMarca>
          <BotonMarca variante="contorno" @click="abrirCita(s.autor, s.tutoria?.id ?? null)">Citar al autor</BotonMarca>
          <BotonMarca v-if="contraparte(s)" variante="contorno" @click="abrirCita(contraparte(s), s.tutoria.id)">Citar a {{ contraparte(s).name }}</BotonMarca>
        </div>
      </article>
    </section>
    <EmptyState v-else mascota="pulgar" :texto="lista.hayFiltros() ? 'No se encontraron envíos con esa búsqueda.' : estado === 'CERRADA' ? 'Todavía no hay envíos respondidos.' : 'No hay envíos pendientes en el buzón.'" />
    <PaginacionPanel :links="sugerencias.meta?.links" />
  </section>
  <DialogoMarca :model-value="!!seleccionada" titulo="Responder" :descripcion="seleccionada ? `${seleccionada.autor.name}: ${seleccionada.asunto}` : ''" @update:model-value="!$event && cerrarRespuesta()">
    <form class="space-y-4" @submit.prevent="responder">
      <NotaFormulario />
      <CampoMarca v-model="form.respuesta" textarea label="Respuesta" rows="5" minlength="10" maxlength="2000" required :error-messages="form.errors.respuesta" hint="La persona la verá en la app y la recibirá por correo. Entre 10 y 2000 caracteres." />
      <div class="acciones-dialogo">
        <BotonMarca type="button" variante="contorno" @click="cerrarRespuesta">Volver</BotonMarca>
        <BotonMarca type="submit" :cargando="form.processing">{{ form.processing ? "Enviando…" : "Enviar respuesta" }}</BotonMarca>
      </div>
    </form>
  </DialogoMarca>
  <CitarDialog v-model="citar.abierto" :citado="citar.citado" :tutoria-id="citar.tutoriaId" />
</template>

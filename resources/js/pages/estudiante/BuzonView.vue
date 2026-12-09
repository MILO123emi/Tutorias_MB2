<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, onMounted } from "vue";
import { useForm } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import { CATEGORIAS, ESTADOS, nombreCategoria } from "@/lib/buzon";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({ sugerencias: Object, tutorias: Array, limite: Number });

const lista = useFiltrosLista({ ordenPorDefecto: "desc" });

const tipos = [
  { value: "SUGERENCIA", title: "Sugerencia" },
  { value: "QUEJA", title: "Queja" },
];

const form = useForm({ tipo: "SUGERENCIA", categoria: "SOBRE_EL_SISTEMA", asunto: "", descripcion: "", tutoria_id: null });

// Desde una tutoría se llega con ?tutoria=ID para quejarse de esa tutoría.
onMounted(() => {
  const id = Number(new URLSearchParams(window.location.search).get("tutoria"));
  if (id && props.tutorias.some((t) => t.id === id)) {
    form.tipo = "QUEJA";
    form.categoria = "OTRO";
    form.tutoria_id = id;
  }
});

const sinResponder = computed(() => props.sugerencias.data.filter((s) => s.estado !== "CERRADA").length);
const enLimite = computed(() => props.sugerencias.meta?.current_page === 1 && sinResponder.value >= props.limite);

function enviar() {
  form.post("/buzon", {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  });
}

const fecha = (iso) => new Date(iso).toLocaleDateString("es-HN", { timeZone: "America/Tegucigalpa", day: "numeric", month: "short", year: "numeric" });
</script>

<template>
  <BandaMarca title="Buzón de sugerencias" subtitle="Cuéntenos qué mejorar o qué salió mal. La administración de su campus le responderá." />
  <section class="contenedor pagina grid gap-6 pt-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
    <form class="tarjeta grid h-fit gap-4 p-5" aria-labelledby="titulo-nuevo" @submit.prevent="enviar" data-enter>
      <NotaFormulario />
      <h2 id="titulo-nuevo" class="titulo-seccion">Nuevo envío</h2>
      <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-semibold">Tipo</legend>
        <div class="flex flex-wrap gap-2">
          <BotonMarca v-for="t in tipos" :key="t.value" :aria-pressed="form.tipo === t.value" :variante="form.tipo === t.value ? 'primario' : 'contorno'" @click="form.tipo = t.value">
            {{ t.title }}
          </BotonMarca>
        </div>
      </fieldset>
      <SelectMarca required v-model="form.categoria" label="Categoría" :items="CATEGORIAS" :error-messages="form.errors.categoria" />
      <CampoMarca v-model="form.asunto" label="Asunto" maxlength="120" required :error-messages="form.errors.asunto" hint="Un título corto, de 5 a 120 caracteres." />
      <CampoMarca
        v-model="form.descripcion"
        textarea
        rows="5"
        label="Descripción"
        maxlength="2000"
        required
        :error-messages="form.errors.descripcion"
        :hint="`${form.descripcion.length} de 2000 caracteres. Mínimo 10.`"
      />
      <SelectMarca
        v-if="tutorias.length"
        v-model="form.tutoria_id"
        label="Tutoría relacionada (opcional)"
        :items="tutorias"
        item-title="texto"
        item-value="id"
        clearable
        todos="Ninguna"
        :error-messages="form.errors.tutoria_id"
      />
      <p v-if="form.errors.general" role="alert" class="campo-error">{{ form.errors.general }}</p>
      <p v-else-if="enLimite" class="info-suave">Tiene {{ limite }} envíos sin responder. Espere una respuesta antes de enviar otro.</p>
      <BotonMarca type="submit" :cargando="form.processing" :disabled="enLimite || undefined">{{ form.processing ? "Enviando…" : "Enviar" }}</BotonMarca>
    </form>

    <section aria-labelledby="titulo-envios" class="min-w-0">
      <h2 id="titulo-envios" class="titulo-seccion mb-4">Mis envíos</h2>
      <FiltroLista
        :buscar="lista.buscar.value"
        :orden="lista.orden.value"
        etiqueta="Buscar en mis envíos"
        placeholder="Buscar por asunto o texto"
        @buscar="lista.alEscribir"
        @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
      />
      <div v-if="sugerencias.data.length" class="grid gap-4">
        <article v-for="s in sugerencias.data" :key="s.id" class="tarjeta min-w-0 p-5" data-enter>
          <div class="flex flex-wrap items-center gap-2">
            <span class="pill" :class="s.tipo === 'QUEJA' ? 'pill-rojo' : 'pill-azul'">{{ s.tipo === "QUEJA" ? "Queja" : "Sugerencia" }}</span>
            <span class="pill" :class="ESTADOS[s.estado]?.clase">{{ ESTADOS[s.estado]?.texto }}</span>
            <span class="text-xs text-muted-foreground">{{ nombreCategoria(s.categoria) }} · <time :datetime="s.created_at">{{ fecha(s.created_at) }}</time></span>
          </div>
          <h3 class="mt-3 break-words font-bold">{{ s.asunto }}</h3>
          <p class="mt-1 whitespace-pre-line break-words text-sm">{{ s.descripcion }}</p>
          <p v-if="s.tutoria" class="mt-2 text-xs text-muted-foreground">Tutoría de {{ s.tutoria.materia }} del {{ s.tutoria.fecha.split("-").reverse().join("/") }}</p>
          <div v-if="s.respuesta" class="respuesta-buzon mt-4">
            <p class="text-xs font-bold uppercase tracking-wide">Respuesta de la administración</p>
            <p class="mt-1 whitespace-pre-line break-words">{{ s.respuesta }}</p>
          </div>
        </article>
      </div>
      <EmptyState v-else mascota="libros" :texto="lista.hayFiltros() ? 'No se encontraron envíos con esa búsqueda.' : 'Todavía no ha enviado sugerencias ni quejas.'" />
      <PaginacionPanel :links="sugerencias.meta?.links" />
    </section>
  </section>
</template>

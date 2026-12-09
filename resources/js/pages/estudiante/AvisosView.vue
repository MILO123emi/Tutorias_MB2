<script setup>
import { computed, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({ notificaciones: Object, citaciones: Array });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "desc" });
const confirmando = ref(null);
const pendientes = computed(() => props.citaciones.filter((c) => !c.enterado));

function enterado(id) {
  router.post(`/avisos/citaciones/${id}/enterado`, {}, { preserveScroll: true, onStart: () => (confirmando.value = id), onFinish: () => (confirmando.value = null) });
}

// A dónde lleva cada aviso dentro de la web.
function destino(aviso) {
  const datos = aviso.data || {};
  if (datos.sugerencia_id) return "/buzon";
  if (datos.citacion_id) return null;
  // La reserva siempre le llega al tutor; en lo demás, un tutor pudo ser el estudiante.
  if (datos.tutoria_id && aviso.tipo === "TutoriaReservada") return "/tutor/agenda";
  if (datos.tutoria_id) return page.props.rol?.es_tutor ? null : "/estudiante/mis-tutorias";
  if (datos.perfil_tutor_id) return "/estudiante/postulacion";
  if (datos.solicitud_id) return "/settings/profile";
  return null;
}

const fecha = (iso) => (iso ? new Date(iso).toLocaleString("es-HN", { timeZone: "America/Tegucigalpa", dateStyle: "medium", timeStyle: "short" }) : "");
const soloFecha = (iso) => new Date(iso).toLocaleDateString("es-HN", { timeZone: "America/Tegucigalpa", dateStyle: "long" });
</script>

<template>
  <BandaMarca title="Avisos" subtitle="Citaciones de Bienestar y novedades de sus tutorías. También le llegan por correo." />
  <section class="contenedor pagina grid gap-8 pt-6">
    <FiltroLista
      class="!mb-0"
      :buscar="lista.buscar.value"
      :orden="lista.orden.value"
      etiqueta="Buscar avisos"
      placeholder="Buscar en citaciones y notificaciones"
      @buscar="lista.alEscribir"
      @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
    />
    <section aria-labelledby="titulo-citaciones">
      <h2 id="titulo-citaciones" class="titulo-seccion mb-4">Citaciones <span v-if="pendientes.length" class="pill pill-rojo ml-2">{{ pendientes.length }} sin confirmar</span></h2>
      <div v-if="citaciones.length" class="grilla">
        <article v-for="c in citaciones" :key="c.id" class="tarjeta flex min-w-0 flex-col p-5" :class="{ 'borde-pendiente': !c.enterado }" data-enter>
          <div class="flex flex-wrap items-center gap-2">
            <span class="pill" :class="c.enterado ? 'pill-verde' : 'pill-amarillo'">{{ c.enterado ? "Enterado" : "Pendiente" }}</span>
            <time class="text-xs text-muted-foreground" :datetime="c.created_at">{{ fecha(c.created_at) }}</time>
          </div>
          <p class="mt-3 whitespace-pre-line break-words">{{ c.mensaje }}</p>
          <p v-if="c.fecha_cita" class="mt-2 text-sm font-semibold">Fecha de la cita: {{ soloFecha(c.fecha_cita) }}</p>
          <div v-if="!c.enterado" class="mt-auto pt-4">
            <BotonMarca :cargando="confirmando === c.id" @click="enterado(c.id)">Enterado</BotonMarca>
          </div>
        </article>
      </div>
      <EmptyState v-else mascota="pulgar" :texto="lista.hayFiltros() ? 'No se encontraron citaciones con esa búsqueda.' : 'No tiene citaciones.'" />
    </section>

    <section aria-labelledby="titulo-avisos">
      <h2 id="titulo-avisos" class="titulo-seccion mb-4">Notificaciones</h2>
      <ul v-if="notificaciones.data.length" class="grid gap-3" role="list">
        <li v-for="n in notificaciones.data" :key="n.id" class="tarjeta min-w-0 p-4" data-enter>
          <div class="flex flex-wrap items-start justify-between gap-2">
            <p class="font-bold">{{ n.data.titulo }} <span v-if="!n.leida" class="pill pill-azul ml-1">Nuevo</span></p>
            <time class="text-xs text-muted-foreground" :datetime="n.created_at">{{ fecha(n.created_at) }}</time>
          </div>
          <p class="mt-1 break-words text-sm">{{ n.data.mensaje }}</p>
          <p v-if="n.data.motivo" class="mt-1 text-sm"><strong>Motivo:</strong> {{ n.data.motivo }}</p>
          <p v-if="n.data.respuesta" class="respuesta-buzon mt-2 whitespace-pre-line break-words">{{ n.data.respuesta }}</p>
          <Link v-if="destino(n)" :href="destino(n)" class="mt-2 inline-block text-sm font-semibold text-primary underline-offset-4 hover:underline">Ver detalle</Link>
        </li>
      </ul>
      <EmptyState v-else mascota="libros" :texto="lista.hayFiltros() ? 'No se encontraron notificaciones con esa búsqueda.' : 'No tiene notificaciones todavía.'" />
      <PaginacionPanel :links="notificaciones.meta?.links" />
    </section>
  </section>
</template>

<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { nextTick, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import UserAvatar from "@/components/UserAvatar.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({ solicitudes: Object, estado: String, campus: Array, carreras: Array });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const aprobando = ref(null);
const seleccionada = ref(null);
const form = useForm({ motivo: "" });
const estados = [
  { value: "PENDIENTE", title: "Pendientes" },
  { value: "APROBADA", title: "Aprobadas" },
  { value: "RECHAZADA", title: "Rechazadas" },
];
let botonRechazo;

// Al cambiar de pestaña se conservan la búsqueda y el orden.
function filtrar(estado) {
  const params = Object.fromEntries(new URL(page.url, "http://x").searchParams);
  delete params.page;
  router.get("/admin/ediciones-perfil", { ...params, estado }, { preserveScroll: true });
}

function nombreCampo(campo) {
  return ({ name: "Nombre", numero_cuenta: "Número de cuenta", carrera_id: "Carrera", campus_id: "Campus" })[campo] || campo;
}

function etiqueta(campo, valor) {
  if (campo === "carrera_id") return props.carreras.find((x) => x.id === Number(valor))?.nombre || valor;
  if (campo === "campus_id") return props.campus.find((x) => x.id === Number(valor))?.nombre || valor;
  return valor ?? "Sin dato";
}

function aprobar(id) {
  router.post(`/admin/ediciones-perfil/${id}/aprobar`, {}, { preserveScroll: true, onStart: () => (aprobando.value = id), onFinish: () => (aprobando.value = null) });
}

function abrir(solicitud, evento) {
  botonRechazo = evento.currentTarget;
  form.reset();
  form.clearErrors();
  seleccionada.value = solicitud;
}

async function cerrar() {
  seleccionada.value = null;
  await nextTick();
  if (botonRechazo?.isConnected) botonRechazo.focus();
  else document.getElementById("contenido")?.focus();
}

function rechazar() {
  form.post(`/admin/ediciones-perfil/${seleccionada.value.id}/rechazar`, {
    preserveScroll: true,
    onSuccess: cerrar,
    onError: (errors) => { if (errors.general) cerrar(); },
  });
}
</script>

<template>
  <BandaMarca title="Ediciones de perfil" subtitle="Revise los cambios que solicitan estudiantes y tutores." />
  <section class="contenedor pagina pt-6">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <p class="m-0 font-semibold" aria-live="polite">Pendientes: {{ estado === "PENDIENTE" ? solicitudes.meta?.total || 0 : "—" }}</p>
    </div>
    <nav aria-label="Estado de solicitud" class="mb-4 flex flex-wrap gap-2">
      <BotonMarca v-for="tab in estados" :key="tab.value" :aria-pressed="tab.value === estado" :variante="tab.value === estado ? 'primario' : 'contorno'" @click="filtrar(tab.value)">
        {{ tab.title }}
      </BotonMarca>
    </nav>
    <p v-if="page.props.errors?.general" role="alert" class="campo-error mb-4">{{ page.props.errors.general }}</p>
    <FiltroLista
      :buscar="lista.buscar.value"
      :orden="lista.orden.value"
      etiqueta="Buscar ediciones de perfil"
      placeholder="Buscar por nombre, correo o motivo"
      :opciones="[{ title: 'Más recientes', value: 'desc' }, { title: 'Más antiguas', value: 'asc' }]"
      @buscar="lista.alEscribir"
      @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
    />
    <section v-if="solicitudes.data.length" class="grilla" aria-label="Solicitudes de edición de perfil">
      <article v-for="solicitud in solicitudes.data" :key="solicitud.id" class="tarjeta min-w-0 p-5" data-enter>
        <div class="flex items-center gap-3">
          <UserAvatar :size="56" :src="solicitud.usuario.foto_url" :nombre="solicitud.usuario.name" />
          <div class="min-w-0 break-words">
            <h2 class="titulo-seccion">{{ solicitud.usuario.name }}</h2>
            <p class="text-sm">Cuenta {{ solicitud.usuario.numero_cuenta || "Sin número" }}</p>
            <p class="text-sm">{{ solicitud.usuario.campus?.nombre || "Sin campus" }} · {{ solicitud.usuario.carrera?.nombre || "Sin carrera" }}</p>
          </div>
        </div>
        <dl class="mt-4 space-y-3 text-sm">
          <div v-for="(cambio, campo) in solicitud.cambios" :key="campo" class="rounded-lg border p-3">
            <dt class="font-bold">{{ nombreCampo(campo) }}</dt>
            <dd class="mt-1 flex flex-wrap items-center gap-2"><span>{{ etiqueta(campo, cambio.antes) }}</span><span aria-hidden="true">→</span><strong class="text-primary">{{ etiqueta(campo, cambio.despues) }}</strong></dd>
          </div>
        </dl>
        <p v-if="solicitud.usuario.es_tutor && solicitud.cambios.carrera_id" class="info-suave mt-3">El cambio de carrera no modifica las materias que ya tiene este tutor.</p>
        <p class="mt-3"><strong>Motivo:</strong> {{ solicitud.motivo }}</p>
        <time class="text-xs text-muted-foreground" :datetime="solicitud.created_at">{{ new Date(solicitud.created_at).toLocaleString("es-HN", { timeZone: "America/Tegucigalpa" }) }}</time>
        <p v-if="solicitud.motivo_rechazo" class="mt-2 text-sm"><strong>Motivo del rechazo:</strong> {{ solicitud.motivo_rechazo }}</p>
        <div v-if="estado === 'PENDIENTE'" class="mt-4 flex flex-wrap gap-2">
          <BotonMarca :cargando="aprobando === solicitud.id" @click="aprobar(solicitud.id)">Aprobar</BotonMarca>
          <BotonMarca variante="peligro" @click="abrir(solicitud, $event)">Rechazar</BotonMarca>
        </div>
      </article>
    </section>
    <EmptyState v-else mascota="pulgar" :texto="lista.hayFiltros() ? 'No se encontraron solicitudes con esa búsqueda.' : estado === 'PENDIENTE' ? 'No hay ediciones de perfil pendientes.' : 'No hay solicitudes en este estado.'" />
    <PaginacionPanel :links="solicitudes.meta?.links" />
  </section>
  <DialogoMarca :model-value="!!seleccionada" titulo="Rechazar edición de perfil" :descripcion="seleccionada?.usuario.name" @update:model-value="!$event && cerrar()">
    <form class="space-y-4" @submit.prevent="rechazar">
      <NotaFormulario />
      <CampoMarca v-model="form.motivo" textarea label="Motivo" rows="4" minlength="10" maxlength="500" required :error-messages="form.errors.motivo" hint="Escriba entre 10 y 500 caracteres." />
      <div class="acciones-dialogo">
        <BotonMarca type="button" variante="contorno" @click="cerrar">Volver</BotonMarca>
        <BotonMarca type="submit" variante="peligro" :cargando="form.processing">Rechazar</BotonMarca>
      </div>
    </form>
  </DialogoMarca>
</template>

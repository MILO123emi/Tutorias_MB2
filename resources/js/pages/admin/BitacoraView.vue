<script setup>
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import EmptyState from "../../components/EmptyState.vue";
import CitarDialog from "../../components/CitarDialog.vue";

const props = defineProps({ eventos: Object, filtros: Object });

const form = reactive({
  pendientes: props.filtros?.pendientes ?? "",
  usuario: props.filtros?.usuario ?? "",
  desde: props.filtros?.desde ?? "",
  hasta: props.filtros?.hasta ?? "",
});

// Panel abierto debajo de los chips: "fecha" | "usuario" | null
const panel = ref(form.desde || form.hasta ? "fecha" : form.usuario ? "usuario" : null);
const alternarPanel = (nombre) => (panel.value = panel.value === nombre ? null : nombre);

const filtrar = () =>
  router.get(
    "/admin/bitacora",
    Object.fromEntries(Object.entries(form).filter(([, value]) => value !== "")),
    { preserveState: true, preserveScroll: true },
  );

const alternarAtencion = () => {
  form.pendientes = form.pendientes === "1" ? "" : "1";
  filtrar();
};

const limpiar = () => {
  form.pendientes = "";
  form.usuario = "";
  form.desde = "";
  form.hasta = "";
  panel.value = null;
  filtrar();
};

const fecha = (iso) =>
  new Date(iso).toLocaleString("es-HN", {
    day: "2-digit",
    month: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  });

// Se puede citar a quien hizo la acción si el evento requiere atención y no es la admin.
const puedeCitar = (evento) =>
  evento.requiere_atencion && !evento.revisado && evento.actor && evento.actor.rol !== "ADMIN";

const dialogo = ref(false);
const seleccionado = ref(null);
const abrirCitacion = (evento) => {
  seleccionado.value = evento;
  dialogo.value = true;
};
</script>

<template>
  <div>
    <BandaMarca
      title="Bitácora"
      subtitle="Eventos registrados y pendientes de atención."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <div class="flex flex-wrap mb-4" style="gap: 8px" role="group" aria-label="Filtros de la bitácora">
        <button
          type="button"
          class="chip"
          :class="{ on: form.pendientes === '1' }"
          :aria-pressed="form.pendientes === '1'"
          @click="alternarAtencion"
        >
          Requiere atención <span v-if="form.pendientes === '1'" aria-hidden="true">✕</span>
        </button>
        <button
          type="button"
          class="chip"
          :class="{ on: panel === 'fecha' || form.desde || form.hasta }"
          @click="alternarPanel('fecha')"
        >
          Fecha
        </button>
        <button
          type="button"
          class="chip"
          :class="{ on: panel === 'usuario' || form.usuario }"
          @click="alternarPanel('usuario')"
        >
          Usuario
        </button>
        <button type="button" class="chip" @click="limpiar">Limpiar</button>
      </div>

      <form
        v-if="panel"
        class="tarjeta filtros p-5 mb-6"
        @submit.prevent="filtrar"
      >
        <template v-if="panel === 'fecha'">
          <CampoMarca v-model="form.desde" type="date" label="Desde" />
          <CampoMarca v-model="form.hasta" type="date" label="Hasta" />
        </template>
        <CampoMarca v-else v-model="form.usuario" label="Nombre del usuario" />
        <BotonMarca type="submit" variante="contorno">Aplicar</BotonMarca>
      </form>

      <CargaLista>
        <ListaAnimada tag="section" class="grid gap-4" aria-label="Eventos de bitácora">
          <article
            v-for="(evento, index) in eventos?.data ?? []"
            :data-index="index"
            :key="evento.id"
            class="tarjeta p-5"
            data-enter
          >
            <div class="flex items-center justify-between" style="gap: 8px">
              <p class="text-xs text-muted-foreground">{{ fecha(evento.created_at) }}</p>
              <EstadoPill
                v-if="evento.requiere_atencion"
                :estado="evento.revisado ? 'REVISADO' : 'PENDIENTE'"
              />
            </div>
            <p class="font-bold mt-2">{{ evento.tipo_evento.replaceAll("_", " ") }}</p>
            <p class="mt-1">{{ evento.detalle }}</p>
            <p class="text-xs text-muted-foreground mt-2">
              {{ evento.actor?.name || "Sistema" }} · {{ evento.entidad || "Sin entidad" }} · #{{
                evento.entidad_id || "—"
              }}
            </p>
            <div v-if="puedeCitar(evento)" class="mt-4">
              <BotonMarca variante="contorno" @click="abrirCitacion(evento)"
                >Citar a {{ evento.actor.name }}</BotonMarca
              >
            </div>
          </article>
        </ListaAnimada>
        <EmptyState v-if="!eventos?.data?.length" texto="No hay eventos con esos filtros." />
        <nav class="pagination mt-6" aria-label="Páginas">
          <a
            v-for="link in eventos?.meta?.links ?? []"
            :key="link.label"
            :href="link.url || undefined"
            class="chip"
            :aria-current="link.active ? 'page' : undefined"
            @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })"
            v-html="link.label"
          />
        </nav>
      </CargaLista>
    </section>

    <CitarDialog
      v-model="dialogo"
      :citado="seleccionado?.actor"
      :tutoria-id="seleccionado?.entidad === 'tutorias' ? seleccionado.entidad_id : undefined"
      :bitacora-id="seleccionado?.id"
    />
  </div>
</template>

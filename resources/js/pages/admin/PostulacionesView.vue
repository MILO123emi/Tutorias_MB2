<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";

const props = defineProps({ postulaciones: Object });
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const procesando = ref(null);
const dialogo = ref(false);
const seleccionada = ref(null);
const aprobar = (id) =>
  router.post(`/admin/postulaciones/${id}/aprobar`, {}, { preserveScroll: true, onStart: () => (procesando.value = id), onFinish: () => (procesando.value = null) });
const abrirRechazo = (item) => {
  seleccionada.value = item;
  dialogo.value = true;
};
const rechazar = (motivo) =>
  router.post(
    `/admin/postulaciones/${seleccionada.value.id}/rechazar`,
    { motivo },
    {
      onSuccess: () => {
        dialogo.value = false;
      },
    },
  );
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";
</script>

<template>
  <div>
    <BandaMarca
      title="Postulaciones"
      subtitle="Revise las solicitudes para dar tutorías."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <FiltroLista
        :buscar="lista.buscar.value"
        :orden="lista.orden.value"
        etiqueta="Buscar postulaciones"
        placeholder="Buscar por nombre o correo"
        :opciones="[{ title: 'Más antiguos', value: 'asc' }, { title: 'Más recientes', value: 'desc' }]"
        @buscar="lista.alEscribir"
        @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
      />
      <CargaLista>
        <ListaAnimada tag="section" class="grilla" aria-label="Postulaciones pendientes">
          <article
            v-for="(p, index) in postulaciones?.data ?? []"
            :data-index="index"
            :key="p.id"
            class="tarjeta flex min-w-0 flex-col gap-4 p-5"
            data-enter
          >
            <header class="min-w-0">
              <h2 class="titulo-seccion">{{ p.postulante?.name }}</h2>
              <p class="mt-1 break-words text-sm text-muted-foreground">
                {{ p.postulante?.email }}<template v-if="p.postulante?.carrera?.nombre"> · {{ p.postulante.carrera.nombre }}</template>
              </p>
            </header>
            <section>
              <h3 class="text-xs font-bold uppercase tracking-wide text-muted-foreground">Presentación</h3>
              <p class="mt-1 break-words text-sm" :class="{ 'text-muted-foreground': !p.bio }">
                {{ p.bio || "Sin presentación." }}
              </p>
            </section>
            <section>
              <h3 class="text-xs font-bold uppercase tracking-wide text-muted-foreground">
                Materias ({{ p.materias?.length ?? 0 }})
              </h3>
              <div class="mt-2 flex flex-wrap" style="gap: 6px">
                <span v-for="m in p.materias" :key="m.id" class="chip chip-materia">{{
                  m.nombre
                }}</span>
              </div>
            </section>
            <div class="mt-auto flex flex-wrap pt-1" style="gap: 8px">
              <BotonMarca class="flex-1" :cargando="procesando === p.id" @click="aprobar(p.id)"
                >Aprobar</BotonMarca
              >
              <BotonMarca variante="peligro" class="flex-1" @click="abrirRechazo(p)"
                >Rechazar</BotonMarca
              >
            </div>
          </article>
        </ListaAnimada>
        <PaginacionPanel :links="postulaciones?.meta?.links" />

        <EmptyState
          v-if="!postulaciones?.data?.length"
          mascota="pulgar"
          :texto="lista.hayFiltros() ? 'No hay postulaciones con esa búsqueda.' : 'No hay postulaciones pendientes.'"
        />
      </CargaLista>
    </section>
    <MotivoDialog
      v-model="dialogo"
      titulo="Rechazar postulación"
      mensaje="Indique el motivo para que la persona pueda corregir su solicitud."
      confirmar="Rechazar"
      @confirmar="rechazar"
    />
  </div>
</template>

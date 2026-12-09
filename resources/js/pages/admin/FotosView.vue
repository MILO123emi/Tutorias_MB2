<script setup>
import { ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";
import UserAvatar from "../../components/UserAvatar.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

defineProps({ fotos: Object });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const procesando = ref(null);
const aprobar = (id) =>
  router.post(`/admin/fotos/${id}/aprobar`, {}, { preserveScroll: true, onStart: () => (procesando.value = id), onFinish: () => (procesando.value = null) });
const dialogo = ref(false);
const seleccionada = ref(null);
const rechazar = (motivo) =>
  router.post(
    `/admin/fotos/${seleccionada.value.id}/rechazar`,
    { motivo },
    {
      onSuccess: () => {
        dialogo.value = false;
      },
    },
  );
import BotonMarca from "@/components/magnus/BotonMarca.vue";
</script>

<template>
  <div>
    <BandaMarca
      title="Fotos pendientes"
      subtitle="Compare la foto actual con la solicitud."
      :back="page.props.rol?.es_admin ? '/admin' : '/admin/cuentas'"
    />
    <section class="contenedor pagina pt-6">
      <FiltroLista
        :buscar="lista.buscar.value"
        :orden="lista.orden.value"
        etiqueta="Buscar solicitudes de foto"
        placeholder="Buscar por nombre o correo"
        :opciones="[{ title: 'Más antiguos', value: 'asc' }, { title: 'Más recientes', value: 'desc' }]"
        @buscar="lista.alEscribir"
        @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
      />
      <section v-if="fotos?.data?.length" class="grilla" aria-label="Solicitudes de foto">
        <article v-for="f in fotos.data" :key="f.id" class="tarjeta p-5" data-enter>
          <h2 class="titulo-seccion">{{ f.usuario?.name }}</h2>
          <p class="text-sm text-muted-foreground">{{ f.usuario?.email }}</p>
          <div class="flex items-center justify-around mt-4" style="gap: 12px">
            <figure>
              <UserAvatar :size="112" :src="f.usuario?.foto_actual_url" :nombre="f.usuario?.name" />
              <figcaption class="text-xs">Actual</figcaption>
            </figure>
            <figure>
              <img :src="f.foto_nueva_url" alt="Foto propuesta" class="foto" />
              <figcaption class="text-xs">Nueva</figcaption>
            </figure>
          </div>
          <div class="flex mt-4" style="gap: 8px">
            <BotonMarca
              class="flex-1"
              :cargando="procesando === f.id"
              @click="aprobar(f.id)"
              >Aprobar</BotonMarca
            >
            <BotonMarca
              variante="peligro"
              class="flex-1"
              @click="
                seleccionada = f;
                dialogo = true;
              "
              >Rechazar</BotonMarca
            >
          </div>
        </article>
      </section>
      <EmptyState
        v-else
        mascota="pulgar"
        :texto="lista.hayFiltros() ? 'No hay solicitudes de foto con esa búsqueda.' : 'No hay fotos pendientes de revisión.'"
      />
      <PaginacionPanel :links="fotos?.meta?.links" />
    </section>
    <MotivoDialog
      v-model="dialogo"
      titulo="Rechazar foto"
      mensaje="Indique por qué no se puede aprobar esta foto."
      confirmar="Rechazar"
      @confirmar="rechazar"
    />
  </div>
</template>

<style scoped>
.foto {
  width: 112px;
  height: 112px;
  object-fit: cover;
  border-radius: 16px;
}
figure {
  margin: 0;
  text-align: center;
}
</style>

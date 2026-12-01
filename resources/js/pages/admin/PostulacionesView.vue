<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";

const props = defineProps({ postulaciones: Object });
const dialogo = ref(false);
const seleccionada = ref(null);
const aprobar = (id) => router.post(`/admin/postulaciones/${id}/aprobar`);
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
</script>

<template>
  <div>
    <BandaMarca
      title="Postulaciones"
      subtitle="Revisá las solicitudes para dar tutorías."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <CargaLista>
        <ListaAnimada tag="section" class="grilla" aria-label="Postulaciones pendientes">
          <article
            v-for="(p, index) in postulaciones?.data ?? []"
            :data-index="index"
            :key="p.id"
            class="tarjeta p-5"
            data-enter
          >
            <h2 class="titulo-seccion">{{ p.postulante?.name }}</h2>
            <p class="text-sm text-muted-foreground">
              {{ p.postulante?.email }} · {{ p.postulante?.carrera?.nombre }}
            </p>
            <p>{{ p.bio || "Sin presentación." }}</p>
            <div class="flex flex-wrap" style="gap: 6px">
              <span v-for="m in p.materias" :key="m.id" class="chip chip-materia">{{
                m.nombre
              }}</span>
            </div>
            <div class="flex mt-4" style="gap: 8px">
              <BotonMarca class="boton-marca btn-primario flex-1" @click="aprobar(p.id)"
                >Aprobar</BotonMarca
              >
              <BotonMarca class="boton-marca btn-peligro flex-1" @click="abrirRechazo(p)"
                >Rechazar</BotonMarca
              >
            </div>
          </article>
        </ListaAnimada>
        <nav v-if="postulaciones?.data?.length" class="pagination mt-6" aria-label="Páginas">
          <a
            v-for="link in postulaciones?.meta?.links ?? []"
            :key="link.label"
            :href="link.url || undefined"
            class="chip"
            :aria-current="link.active ? 'page' : undefined"
            @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })"
            v-html="link.label"
          />
        </nav>

        <EmptyState
          v-if="!postulaciones?.data?.length"
          mascota="pulgar"
          texto="No hay postulaciones pendientes."
        />
      </CargaLista>
    </section>
    <MotivoDialog
      v-model="dialogo"
      titulo="Rechazar postulación"
      mensaje="Indicá el motivo para que la persona pueda corregir su solicitud."
      confirmar="Rechazar"
      @confirmar="rechazar"
    />
  </div>
</template>

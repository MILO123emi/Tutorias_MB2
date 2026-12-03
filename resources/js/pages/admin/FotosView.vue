<script setup>
import { ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EmptyState from "../../components/EmptyState.vue";
import MotivoDialog from "../../components/MotivoDialog.vue";
import UserAvatar from "../../components/UserAvatar.vue";

defineProps({ fotos: Object });
const page = usePage();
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
      subtitle="Compará la foto actual con la solicitud."
      :back="page.props.rol?.es_admin ? '/admin' : '/admin/cuentas'"
    />
    <section class="contenedor pagina pt-6">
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
              class="boton-marca btn-primario flex-1"
              @click="router.post(`/admin/fotos/${f.id}/aprobar`)"
              >Aprobar</BotonMarca
            >
            <BotonMarca
              class="boton-marca btn-peligro flex-1"
              @click="
                seleccionada = f;
                dialogo = true;
              "
              >Rechazar</BotonMarca
            >
          </div>
        </article>
      </section>
      <EmptyState v-else mascota="pulgar" texto="No hay fotos pendientes de revisión." />
      <nav v-if="fotos?.meta?.links?.length" class="pagination mt-6" aria-label="Páginas">
        <a
          v-for="link in fotos?.meta?.links ?? []"
          :key="link.label"
          :href="link.url || undefined"
          class="chip"
          :aria-current="link.active ? 'page' : undefined"
          @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })"
          v-html="link.label"
        />
      </nav>
    </section>
    <MotivoDialog
      v-model="dialogo"
      titulo="Rechazar foto"
      mensaje="Indicá por qué no se puede aprobar esta foto."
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

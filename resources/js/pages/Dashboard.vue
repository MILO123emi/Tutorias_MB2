<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import { dashboard } from "@/routes";

defineOptions({
  layout: {
    breadcrumbs: [
      {
        title: "Dashboard",
        href: dashboard(),
      },
    ],
  },
});
</script>

<template>
  <div>
    <Head title="Mi espacio" /><BandaMarca
      title="Tu espacio de aprendizaje"
      subtitle="Elegí una sección del menú para continuar."
    />
    <div class="contenedor pagina"><EstadoVacio texto="Todo listo para tu próxima tutoría." /></div>
  </div>
</template>

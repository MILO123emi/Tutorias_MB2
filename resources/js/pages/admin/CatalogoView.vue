<script setup>
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BloqueCatalogo from "@/components/catalogo/BloqueCatalogo.vue";
import CampusCatalogo from "@/components/catalogo/CampusCatalogo.vue";
import ImportarClases from "@/components/catalogo/ImportarClases.vue";
defineProps({ carreras: Array, campus: { type: Array, default: () => [] } });
const page = usePage();
const refresco = ref(0);
const secciones = [{ id: "campus", nombre: "Campus" }, { id: "carreras", nombre: "Carreras" }, { id: "clases", nombre: "Clases" }];
const seccion = computed(() => {
  const valor = new URL(page.url, "http://x").searchParams.get("seccion");
  return secciones.some((s) => s.id === valor) ? valor : "clases";
});
function elegir(id) {
  router.get("/admin/catalogo", { seccion: id }, { preserveState: true, preserveScroll: true });
}
</script>
<template>
  <div>
    <BandaMarca title="Gestión académica" subtitle="Administre campus, carreras y clases del programa." />
    <div class="contenedor pagina space-y-6 pt-6">
      <nav class="flex flex-wrap gap-3" aria-label="Gestión académica">
        <button v-for="item in secciones" :key="item.id" type="button" class="chip" :class="{ on: seccion === item.id }" :aria-current="seccion === item.id ? 'page' : undefined" @click="elegir(item.id)">{{ item.nombre }}</button>
      </nav>
      <CampusCatalogo v-if="seccion === 'campus'" :campus="campus" />
      <BloqueCatalogo v-else-if="seccion === 'carreras'" tipo="carrera" :carreras="carreras" />
      <section v-else class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <p class="text-sm text-muted-foreground">Importe clases desde un CSV. Deje carrera_codigo vacío para una clase general.</p>
          <ImportarClases @importado="refresco++" />
        </div>
        <BloqueCatalogo :key="`clase-${refresco}`" tipo="clase" :carreras="carreras" />
      </section>
    </div>
  </div>
</template>

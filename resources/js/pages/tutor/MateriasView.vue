<script setup>
import { useForm } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import SelectorMaterias from "@/components/magnus/SelectorMaterias.vue";

const props = defineProps({ materias: Array, seleccionadas: Array });
const form = useForm({ materias: [...props.seleccionadas] });
function guardar() {
  form.put("/tutor/materias", { preserveScroll: true });
}
</script>

<template>
  <BandaMarca title="Mis materias" subtitle="Elegí las materias que ofrecés como tutor." />
  <section class="contenedor pagina space-y-5 pt-6">
    <form class="tarjeta space-y-5 p-5" @submit.prevent="guardar">
      <fieldset><legend class="titulo-seccion mb-3">Materias de tu carrera</legend><SelectorMaterias v-model:seleccionadas="form.materias" :lista="materias" /></fieldset>
      <p v-if="form.errors.materias" role="alert" class="campo-error">{{ form.errors.materias }}</p>
      <BotonMarca type="submit" :disabled="form.processing">Guardar</BotonMarca>
    </form>
  </section>
</template>

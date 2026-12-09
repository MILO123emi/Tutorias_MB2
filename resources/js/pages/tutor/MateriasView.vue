<script setup>
import { useForm } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import SelectorMaterias from "@/components/magnus/SelectorMaterias.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";

const props = defineProps({ materias: Array, seleccionadas: Array });
const form = useForm({ materias: [...props.seleccionadas] });
function guardar() {
  form.put("/tutor/materias", { preserveScroll: true });
}
</script>

<template>
  <BandaMarca title="Mis materias" subtitle="Elija las materias que ofrece como tutor." />
  <section class="contenedor pagina space-y-5 pt-6">
    <EstadoVacio v-if="!materias.length" mascota="libros" texto="Su carrera todavía no tiene materias en el catálogo. Cuando la administración las agregue, podrá elegirlas aquí." />
    <form v-else class="tarjeta space-y-5 p-5" @submit.prevent="guardar">
      <NotaFormulario />
      <fieldset><legend class="titulo-seccion mb-3">Materias de su carrera y clases generales <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></legend><SelectorMaterias v-model:seleccionadas="form.materias" :lista="materias" /></fieldset>
      <p v-if="form.errors.materias" role="alert" class="campo-error">{{ form.errors.materias }}</p>
      <BotonMarca type="submit" :cargando="form.processing">Guardar</BotonMarca>
    </form>
  </section>
</template>

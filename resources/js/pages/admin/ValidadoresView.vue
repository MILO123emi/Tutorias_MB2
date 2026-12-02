<script setup>
import { ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";

const props = defineProps({ validadores: Object, candidatos: Array, q: String });
const page = usePage();
const busqueda = ref(props.q);
const form = useForm({ user_id: null });
const retiro = useForm({});
const seleccionado = ref(null);

function buscar() {
  form.reset();
  form.clearErrors();
  router.get("/admin/validadores", { q: busqueda.value.trim() }, { preserveState: true, preserveScroll: true });
}
function nombrar() {
  form.post("/admin/validadores", { preserveScroll: true, onSuccess: () => form.reset() });
}
function quitar() {
  retiro.delete("/admin/validadores/" + seleccionado.value.id, {
    preserveScroll: true,
    onFinish: () => { seleccionado.value = null; },
  });
}
</script>

<template>
  <BandaMarca title="Validadores" subtitle="Nombrá estudiantes para revisar cuentas y fotos." />
  <section class="contenedor pagina space-y-6 pt-6">
    <p v-if="page.props.errors?.general" role="alert" class="campo-error">{{ page.props.errors.general }}</p>
    <div class="tarjeta space-y-4 p-5">
      <h2 class="titulo-seccion">Nombrar validador</h2>
      <form class="flex flex-wrap items-end gap-3" @submit.prevent="buscar">
        <div class="min-w-0 grow">
          <CampoMarca v-model="busqueda" label="Nombre, correo o número de cuenta" type="search"
            required minlength="2" maxlength="255" :error-messages="page.props.errors?.q" />
        </div>
        <BotonMarca type="submit">Buscar</BotonMarca>
      </form>
      <form v-if="candidatos.length" class="space-y-3" @submit.prevent="nombrar">
        <SelectMarca v-model="form.user_id" label="Estudiante" :items="candidatos.map(c => ({ title: c.name + ' · ' + c.email, value: c.id }))"
          :error-messages="form.errors.user_id" />
        <BotonMarca type="submit" :disabled="!form.user_id || form.processing">Nombrar</BotonMarca>
      </form>
      <p v-else-if="q.length >= 2" role="status">No encontramos estudiantes disponibles.</p>
    </div>
    <section v-if="validadores.data.length" class="grilla" aria-label="Validadores">
      <article v-for="persona in validadores.data" :key="persona.id" class="tarjeta min-w-0 break-words p-5">
        <h2 class="titulo-seccion">{{ persona.name }}</h2>
        <p>{{ persona.email }}</p>
        <p>{{ persona.campus?.nombre || "Sin campus" }}</p>
        <BotonMarca class="mt-3" variante="peligro" @click="seleccionado = persona">Quitar</BotonMarca>
      </article>
    </section>
    <EmptyState v-else mascota="pulgar" texto="Todavía no hay validadores." />
    <PaginacionPanel :links="validadores.meta?.links" />
  </section>
  <DialogoMarca :model-value="!!seleccionado" titulo="Quitar validador"
    :descripcion="seleccionado?.name" @update:model-value="!$event && (seleccionado = null)">
    <div class="acciones-dialogo">
      <BotonMarca variante="contorno" @click="seleccionado = null">Volver</BotonMarca>
      <BotonMarca variante="peligro" :disabled="retiro.processing" @click="quitar">Quitar validador</BotonMarca>
    </div>
  </DialogoMarca>
</template>

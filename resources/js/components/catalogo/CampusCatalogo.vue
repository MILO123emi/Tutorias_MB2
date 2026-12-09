<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, ref } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import { toast } from "vue-sonner";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

defineProps({ campus: Array });

// Sin orden elegido la lista sale alfabética; "Más recientes/antiguos" ordena por fecha de alta.
const lista = useFiltrosLista({ ordenPorDefecto: "" });
const opcionesOrden = [
  { title: "Por nombre (A-Z)", value: "" },
  { title: "Más recientes", value: "desc" },
  { title: "Más antiguos", value: "asc" },
];

const editando = ref(null);
const formAbierto = ref(false);
const form = useForm({ nombre: "", ciudad: "", direccion: "", telefono: "", activo: true });

function abrirCrear() {
  editando.value = null;
  form.reset();
  form.clearErrors();
  formAbierto.value = true;
}
function abrirEditar(campus) {
  editando.value = campus;
  form.clearErrors();
  form.nombre = campus.nombre;
  form.ciudad = campus.ciudad;
  form.direccion = campus.direccion;
  form.telefono = campus.telefono ?? "";
  form.activo = campus.activo;
  formAbierto.value = true;
}
function guardar() {
  const opciones = {
    preserveScroll: true,
    onSuccess: () => {
      formAbierto.value = false;
    },
    onError: (errores) => {
      if (errores.activo) toast.error(errores.activo);
    },
  };
  editando.value ? form.put(`/admin/campus/${editando.value.id}`, opciones) : form.post("/admin/campus", opciones);
}

// Desactivar pide confirmación; activar va directo.
const aDesactivar = ref(null);
const cambiando = ref(null);
const confirmacionAbierta = computed({
  get: () => !!aDesactivar.value,
  set: (abierta) => {
    if (!abierta) aDesactivar.value = null;
  },
});
function cambiarEstado(campus, activo) {
  router.put(
    `/admin/campus/${campus.id}`,
    { nombre: campus.nombre, ciudad: campus.ciudad, direccion: campus.direccion, telefono: campus.telefono ?? "", activo },
    {
      preserveScroll: true,
      onStart: () => (cambiando.value = campus.id),
      onError: (errores) => toast.error(errores.activo || errores.general || "No se pudo cambiar el estado del campus."),
      onFinish: () => {
        cambiando.value = null;
        aDesactivar.value = null;
      },
    },
  );
}
</script>

<template>
  <div>
    <section class="space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted-foreground">Un campus no se borra: se desactiva. Solo puede desactivarlo si ya no tiene usuarios activos.</p>
        <BotonMarca @click="abrirCrear">Agregar campus</BotonMarca>
      </div>

      <FiltroLista
        :buscar="lista.buscar.value"
        :orden="lista.orden.value"
        etiqueta="Buscar campus"
        placeholder="Buscar por nombre, ciudad o dirección"
        :opciones="opcionesOrden"
        @buscar="lista.alEscribir"
        @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
      />

      <CargaLista>
        <ListaAnimada v-if="campus.length" tag="section" class="grilla" aria-label="Campus">
          <article v-for="(item, index) in campus" :key="item.id" :data-index="index" class="tarjeta min-w-0 break-words p-5">
            <h2 class="titulo-seccion">{{ item.nombre }}</h2>
            <p>{{ item.ciudad }}</p>
            <p class="text-sm text-muted-foreground">{{ item.direccion }}</p>
            <p v-if="item.telefono" class="text-sm">Tel. {{ item.telefono }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
              <span class="chip" :class="{ on: item.activo }">{{ item.activo ? "Activo" : "Inactivo" }}</span>
              <span class="chip">{{ item.usuarios_activos ?? 0 }} {{ item.usuarios_activos === 1 ? "usuario activo" : "usuarios activos" }}</span>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
              <BotonMarca variante="contorno" @click="abrirEditar(item)">Editar</BotonMarca>
              <BotonMarca v-if="item.activo" variante="peligro" @click="aDesactivar = item">Desactivar</BotonMarca>
              <BotonMarca v-else variante="contorno" :cargando="cambiando === item.id" @click="cambiarEstado(item, true)">Activar</BotonMarca>
            </div>
          </article>
        </ListaAnimada>
        <EstadoVacio
          v-else
          mascota="pulgar"
          :texto="lista.hayFiltros() ? 'No se encontraron campus con esa búsqueda.' : 'Todavía no hay campus. Agregue el primero.'"
          :accion="lista.hayFiltros() ? undefined : 'Agregar campus'"
          @accion="abrirCrear"
        />
      </CargaLista>
    </section>

    <DialogoMarca v-model="formAbierto" :titulo="editando ? 'Editar campus' : 'Agregar campus'" descripcion="Estos datos se muestran al registrarse y en los perfiles.">
      <form class="space-y-4" novalidate @submit.prevent="guardar">
      <NotaFormulario />
        <CampoMarca v-model="form.nombre" label="Nombre del campus" required maxlength="255" :error-messages="form.errors.nombre" />
        <CampoMarca v-model="form.ciudad" label="Ciudad" required maxlength="255" :error-messages="form.errors.ciudad" />
        <CampoMarca v-model="form.direccion" label="Dirección" required maxlength="255" :error-messages="form.errors.direccion" />
        <CampoMarca v-model="form.telefono" label="Teléfono (opcional)" maxlength="30" :error-messages="form.errors.telefono" />
        <p v-if="form.errors.activo" role="alert" class="campo-error">{{ form.errors.activo }}</p>
        <div class="acciones-dialogo">
          <BotonMarca variante="contorno" @click="formAbierto = false">Cancelar</BotonMarca>
          <BotonMarca type="submit" :cargando="form.processing">{{ form.processing ? "Guardando…" : editando ? "Guardar cambios" : "Agregar campus" }}</BotonMarca>
        </div>
      </form>
    </DialogoMarca>

    <DialogoMarca
      v-model="confirmacionAbierta"
      titulo="Desactivar campus"
      :descripcion="`${aDesactivar?.nombre} dejará de aparecer al registrarse. Solo se puede desactivar si no tiene usuarios activos. Puede activarlo de nuevo cuando lo necesite.`"
    >
      <div class="acciones-dialogo">
        <BotonMarca variante="contorno" @click="confirmacionAbierta = false">Cancelar</BotonMarca>
        <BotonMarca variante="peligro" :cargando="cambiando === aDesactivar?.id" @click="cambiarEstado(aDesactivar, false)">Desactivar</BotonMarca>
      </div>
    </DialogoMarca>
  </div>
</template>

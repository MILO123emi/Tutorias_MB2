<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectorBuscable from "./SelectorBuscable.vue";

// Formulario de una clase o de una carrera. Con `modelo` edita; sin él, crea.
const props = defineProps({
    tipo: { type: String, required: true }, // "clase" | "carrera"
    modelo: Object,
    carreras: { type: Array, default: () => [] },
});
const emit = defineEmits(["guardado"]);

const esClase = computed(() => props.tipo === "clase");
const ruta = computed(() => `/admin/catalogo/${esClase.value ? "clases" : "carreras"}`);
const form = useForm({ codigo: "", nombre: "", carrera_id: "general", facultad: "" });
const carreraItems = computed(() => [{ id: "general", titulo: "General (todas las carreras)" }, ...props.carreras.map((c) => ({ id: c.id, titulo: c.codigo ? `${c.codigo} · ${c.nombre}` : c.nombre }))]);

function llenar() {
    form.clearErrors();
    form.codigo = props.modelo?.codigo ?? "";
    form.nombre = props.modelo?.nombre ?? "";
    form.carrera_id = props.modelo?.carrera?.id ?? "general";
    form.facultad = props.modelo?.facultad ?? "";
    form.defaults();
}
watch(() => props.modelo, llenar, { immediate: true });

function guardar() {
    const opciones = {
        preserveScroll: true,
        errorBag: `${props.modelo ? "editar" : "crear"}${esClase.value ? "Clase" : "Carrera"}`,
        onSuccess: () => {
            form.reset();
            emit("guardado");
        },
    };
    const datos = form.transform((d) => (esClase.value ? { codigo: d.codigo, nombre: d.nombre, carrera_id: d.carrera_id === "general" ? null : d.carrera_id } : { codigo: d.codigo, nombre: d.nombre, facultad: d.facultad || null }));
    props.modelo ? datos.put(`${ruta.value}/${props.modelo.id}`, opciones) : datos.post(ruta.value, opciones);
}
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="guardar">
      <NotaFormulario />
        <CampoMarca
            v-model="form.codigo"
            label="Código"
            required
            maxlength="20"
            :hint="esClase ? 'Por ejemplo: ESG1-ES101.' : 'Por ejemplo: ING-SIS. Va en mayúsculas y sin espacios.'"
            :error-messages="form.errors.codigo"
        />
        <CampoMarca v-model="form.nombre" label="Nombre de la clase o carrera" required maxlength="120" :error-messages="form.errors.nombre" />
        <template v-if="esClase">
            <SelectorBuscable
                v-model="form.carrera_id"
                label="Carrera"
                :items="carreraItems"
                placeholder="Busque una carrera"
                vacio="No hay carreras con ese nombre."
                :error-messages="form.errors.carrera_id"
            />
        </template>
        <CampoMarca v-if="!esClase" v-model="form.facultad" label="Facultad (opcional)" maxlength="120" :error-messages="form.errors.facultad" />
        <BotonMarca type="submit" :cargando="form.processing">
            {{ form.processing ? "Guardando…" : modelo ? "Guardar cambios" : esClase ? "Crear clase" : "Crear carrera" }}
        </BotonMarca>
    </form>
</template>

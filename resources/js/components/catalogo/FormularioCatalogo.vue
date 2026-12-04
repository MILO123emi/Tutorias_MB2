<script setup>
import { computed, watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectorBuscable from "./SelectorBuscable.vue";

// Formulario de una clase o de una facultad. Con `modelo` edita; sin él, crea.
const props = defineProps({
    tipo: { type: String, required: true }, // "clase" | "facultad"
    modelo: Object,
    carreras: { type: Array, default: () => [] },
    facultades: { type: Array, default: () => [] },
});
const emit = defineEmits(["guardado"]);

const esClase = computed(() => props.tipo === "clase");
const ruta = computed(() => `/admin/catalogo/${esClase.value ? "clases" : "facultades"}`);
const form = useForm({ codigo: "", nombre: "", carrera_id: null, facultad_id: null });
const carreraItems = computed(() => props.carreras.map((c) => ({ id: c.id, titulo: c.nombre })));
const facultadItems = computed(() => props.facultades.map((f) => ({ id: f.id, titulo: `${f.codigo} · ${f.nombre}` })));

function llenar() {
    form.clearErrors();
    form.codigo = props.modelo?.codigo ?? "";
    form.nombre = props.modelo?.nombre ?? "";
    form.carrera_id = props.modelo?.carrera?.id ?? null;
    form.facultad_id = props.modelo?.facultad?.id ?? null;
    form.defaults();
}
watch(() => props.modelo, llenar, { immediate: true });

function guardar() {
    const opciones = {
        preserveScroll: true,
        errorBag: `${props.modelo ? "editar" : "crear"}${esClase.value ? "Clase" : "Facultad"}`,
        onSuccess: () => {
            form.reset();
            emit("guardado");
        },
    };
    const datos = form.transform((d) => (esClase.value ? d : { codigo: d.codigo, nombre: d.nombre }));
    props.modelo ? datos.put(`${ruta.value}/${props.modelo.id}`, opciones) : datos.post(ruta.value, opciones);
}
</script>

<template>
    <form class="space-y-4" novalidate @submit.prevent="guardar">
        <CampoMarca
            v-model="form.codigo"
            label="Código"
            required
            maxlength="20"
            :hint="esClase ? 'Por ejemplo: ESG1-ES101.' : 'Por ejemplo: FCS-482.'"
            :error-messages="form.errors.codigo"
        />
        <CampoMarca v-model="form.nombre" label="Nombre" required maxlength="120" :error-messages="form.errors.nombre" />
        <template v-if="esClase">
            <SelectorBuscable
                v-model="form.carrera_id"
                label="Carrera"
                :items="carreraItems"
                placeholder="Busque una carrera"
                vacio="No hay carreras con ese nombre."
                :error-messages="form.errors.carrera_id"
            />
            <SelectorBuscable
                v-model="form.facultad_id"
                label="Facultad"
                :items="facultadItems"
                placeholder="Busque una facultad"
                vacio="No hay facultades con ese nombre o código."
                :error-messages="form.errors.facultad_id"
            />
        </template>
        <BotonMarca type="submit" :disabled="form.processing">
            {{ form.processing ? "Guardando…" : modelo ? "Guardar cambios" : esClase ? "Crear clase" : "Crear facultad" }}
        </BotonMarca>
    </form>
</template>

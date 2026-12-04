<script setup>
import { computed, ref } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import { Eye, Pencil, Plus, Trash2 } from "@lucide/vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import FormularioCatalogo from "./FormularioCatalogo.vue";
import ListaCatalogo from "./ListaCatalogo.vue";
import TarjetaDesplegable from "./TarjetaDesplegable.vue";

// Un bloque del catálogo (Clases o Facultades) con sus cuatro tarjetas: Crear, Editar, Eliminar y Consultar.
const props = defineProps({
    tipo: { type: String, required: true }, // "clase" | "facultad"
    carreras: { type: Array, default: () => [] },
    facultades: { type: Array, default: () => [] },
});
const page = usePage();
const esClase = computed(() => props.tipo === "clase");
const textos = computed(() =>
    esClase.value
        ? { titulo: "Clases", uno: "la clase", url: "/admin/catalogo/clases", buscar: "Buscar clase por nombre o código" }
        : { titulo: "Facultades", uno: "la facultad", url: "/admin/catalogo/facultades", buscar: "Buscar facultad por nombre o código" },
);
const tarjetas = computed(() => [
    { id: "crear", titulo: "Crear", icono: Plus, descripcion: esClase.value ? "Agregue una clase nueva." : "Agregue una facultad nueva." },
    { id: "editar", titulo: "Editar", icono: Pencil, descripcion: "Busque y cambie sus datos." },
    { id: "eliminar", titulo: "Eliminar", icono: Trash2, descripcion: "Solo si nadie la usa." },
    { id: "consultar", titulo: "Consultar", icono: Eye, descripcion: "Busque y revise el catálogo." },
]);

// Una tarjeta abierta a la vez por bloque.
const abierta = ref(null);
const version = ref(0);
const aEditar = ref(null);
const aEliminar = ref(null);
const intentoEliminar = ref(false);
const eliminando = ref(false);

function alternar(id, abrir) {
    abierta.value = abrir ? id : abierta.value === id ? null : abierta.value;
    if (id !== "editar") aEditar.value = null;
    if (id !== "eliminar") intentoEliminar.value = false;
}
function guardado() {
    aEditar.value = null;
    version.value++;
}
const confirmacionAbierta = computed({
    get: () => !!aEliminar.value,
    set: (abierta) => {
        if (!abierta) aEliminar.value = null;
    },
});
function eliminar() {
    const elemento = aEliminar.value;
    intentoEliminar.value = true;
    eliminando.value = true;
    router.delete(`${textos.value.url}/${elemento.id}`, {
        preserveScroll: true,
        onSuccess: () => version.value++,
        onFinish: () => {
            eliminando.value = false;
            aEliminar.value = null;
        },
    });
}
const errorGeneral = computed(() => (intentoEliminar.value ? page.props.errors?.general : null));
</script>

<template>
    <section :aria-labelledby="`bloque-${tipo}`" class="space-y-4">
        <h2 :id="`bloque-${tipo}`" class="titulo-seccion">{{ textos.titulo }}</h2>
        <div class="grid items-start gap-4 min-[900px]:grid-cols-2">
            <TarjetaDesplegable
                v-for="tarjeta in tarjetas"
                :key="tarjeta.id"
                :titulo="tarjeta.titulo"
                :descripcion="tarjeta.descripcion"
                :icono="tarjeta.icono"
                :abierta="abierta === tarjeta.id"
                @update:abierta="alternar(tarjeta.id, $event)"
            >
                <FormularioCatalogo
                    v-if="tarjeta.id === 'crear'"
                    :tipo="tipo"
                    :carreras="carreras"
                    :facultades="facultades"
                    @guardado="version++"
                />

                <template v-else-if="tarjeta.id === 'editar'">
                    <FormularioCatalogo
                        v-if="aEditar"
                        :tipo="tipo"
                        :modelo="aEditar"
                        :carreras="carreras"
                        :facultades="facultades"
                        @guardado="guardado"
                    />
                    <BotonMarca v-if="aEditar" class="mt-3" variante="contorno" @click="aEditar = null">
                        Elegir otra
                    </BotonMarca>
                    <ListaCatalogo
                        v-else
                        :url="textos.url"
                        :etiqueta="textos.buscar"
                        :version="version"
                        elegible
                        :accion="`Editar ${textos.uno}`"
                        @elegir="aEditar = $event"
                    />
                </template>

                <template v-else-if="tarjeta.id === 'eliminar'">
                    <p v-if="errorGeneral" role="alert" class="campo-error mb-3">{{ errorGeneral }}</p>
                    <ListaCatalogo
                        :url="textos.url"
                        :etiqueta="textos.buscar"
                        :version="version"
                        elegible
                        :accion="`Eliminar ${textos.uno}`"
                        @elegir="aEliminar = $event"
                    />
                </template>

                <ListaCatalogo v-else :url="textos.url" :etiqueta="textos.buscar" :version="version" />
            </TarjetaDesplegable>
        </div>

        <DialogoMarca
            v-model="confirmacionAbierta"
            :titulo="esClase ? 'Eliminar clase' : 'Eliminar facultad'"
            :descripcion="`¿Desea eliminar ${textos.uno} ${aEliminar?.nombre ?? ''}? Esta acción no se puede deshacer.`"
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="confirmacionAbierta = false">Cancelar</BotonMarca>
                <BotonMarca variante="peligro" :disabled="eliminando" @click="eliminar">Eliminar</BotonMarca>
            </div>
        </DialogoMarca>
    </section>
</template>

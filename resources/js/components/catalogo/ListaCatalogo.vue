<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Search } from "@lucide/vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import FechasListado from "@/components/magnus/FechasListado.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";

// Lista de 5 en 5 con buscador. Pide los datos al servidor cada vez que cambia la búsqueda,
// la página o `version` (sube cuando se crea, edita o elimina algo).
const props = defineProps({
    url: { type: String, required: true },
    carreras: { type: Array, default: () => [] },
    etiqueta: { type: String, default: "Buscar por nombre o código" },
    // Si es true, cada fila es un botón que avisa cuál se eligió.
    elegible: Boolean,
    version: { type: Number, default: 0 },
    // Texto del botón de cada fila elegible, para lectores de pantalla.
    accion: { type: String, default: "Elegir" },
});
const emit = defineEmits(["elegir"]);

// Las clases traen su carrera; las carreras traen cuántas clases tienen.
const detalle = (fila) => {
    if (fila.carrera) return fila.carrera.nombre;
    if (typeof fila.materias_count === "number") return [fila.facultad, `${fila.materias_count} ${fila.materias_count === 1 ? "clase" : "clases"}`].filter(Boolean).join(" · ");
    return "General";
};

const texto = ref("");
// Vacío = alfabético; "desc" y "asc" ordenan por fecha de alta.
const orden = ref("");
const carrera = ref("");
const desde = ref("");
const hasta = ref("");
const opcionesOrden = [
    { title: "Por nombre (A-Z)", value: "" },
    { title: "Más recientes", value: "desc" },
    { title: "Más antiguos", value: "asc" },
];
const pagina = ref(1);
const filas = ref([]);
const ultimaPagina = ref(1);
const total = ref(0);
const cargando = ref(false);
const fallo = ref(false);
let intento = 0;
let espera = null;

async function cargar() {
    const actual = ++intento;
    cargando.value = true;
    fallo.value = false;
    const parametros = new URLSearchParams({ page: String(pagina.value) });
    if (texto.value.trim()) parametros.set("buscar", texto.value.trim());
    if (orden.value) parametros.set("orden", orden.value);
    if (carrera.value) parametros.set("carrera_id", carrera.value);
    if (desde.value) parametros.set("desde", desde.value);
    if (hasta.value) parametros.set("hasta", hasta.value);
    try {
        const respuesta = await fetch(`${props.url}?${parametros}`, {
            headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" },
            credentials: "same-origin",
        });
        if (!respuesta.ok) throw new Error(String(respuesta.status));
        const cuerpo = await respuesta.json();
        if (actual !== intento) return;
        filas.value = cuerpo.data;
        ultimaPagina.value = cuerpo.meta?.last_page ?? 1;
        total.value = cuerpo.meta?.total ?? cuerpo.data.length;
        // Si se borró la última fila de la última página, vuelve a la anterior.
        if (!filas.value.length && pagina.value > 1) {
            pagina.value = Math.max(1, ultimaPagina.value);
        }
    } catch {
        if (actual === intento) fallo.value = true;
    } finally {
        if (actual === intento) cargando.value = false;
    }
}

watch(texto, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        pagina.value = 1;
        cargar();
    }, 300);
});
watch([orden, carrera, desde, hasta], () => {
    pagina.value = 1;
    cargar();
});
watch([pagina, () => props.version], cargar);
onMounted(cargar);
onBeforeUnmount(() => clearTimeout(espera));
</script>

<template>
    <div class="space-y-3">
        <div class="relative">
            <Search :size="16" class="pointer-events-none absolute left-3 top-[42px] text-muted-foreground" aria-hidden="true" />
            <CampoMarca v-model="texto" :label="etiqueta" type="search" maxlength="120" class="[&_input]:pl-9" />
        </div>
        <SelectMarca
            :model-value="orden"
            label="Orden"
            hide-label
            :items="opcionesOrden"
            @update:model-value="orden = $event ?? ''"
        />

        <SelectMarca v-if="url.includes('clases')" v-model="carrera" label="Carrera" :items="[{ title: 'Todas las carreras', value: '' }, { title: 'Generales', value: 'generales' }, ...carreras.map((c) => ({ title: c.nombre, value: String(c.id) }))]" />
        <FechasListado :desde="desde" :hasta="hasta" @cambiar="desde = $event.desde; hasta = $event.hasta" />
        <p v-if="fallo" role="alert" class="campo-error">
            No se pudo cargar la lista. Intente de nuevo.
            <button type="button" class="font-bold underline" @click="cargar">Reintentar</button>
        </p>
        <ul v-else class="space-y-2" :aria-busy="cargando" :class="{ 'opacity-60': cargando }">
            <li v-for="fila in filas" :key="fila.id">
                <component
                    :is="elegible ? 'button' : 'div'"
                    :type="elegible ? 'button' : undefined"
                    class="block w-full min-w-0 rounded-xl border bg-card px-3 py-2 text-left"
                    :class="{ 'hover:bg-accent focus-visible:ring-2 focus-visible:ring-primary outline-none': elegible }"
                    @click="elegible && emit('elegir', fila)"
                >
                    <slot name="fila" :fila="fila">
                        <span class="block text-xs text-muted-foreground">{{ fila.codigo || "Sin código" }}</span>
                        <span class="block break-words font-extrabold uppercase">{{ fila.nombre }}</span>
                        <span v-if="detalle(fila)" class="block text-xs text-muted-foreground">{{ detalle(fila) }}</span>
                    </slot>
                    <span v-if="elegible" class="sr-only">{{ accion }}</span>
                </component>
            </li>
            <li v-if="!filas.length && !cargando" class="px-1 py-2 text-sm text-muted-foreground">
                {{ texto.trim() ? "No hay resultados para esa búsqueda." : "Todavía no hay registros." }}
            </li>
        </ul>

        <nav v-if="ultimaPagina > 1" class="flex items-center justify-between gap-2" aria-label="Páginas de la lista">
            <BotonMarca variante="contorno" :disabled="pagina <= 1 || cargando" @click="pagina--">Anterior</BotonMarca>
            <span class="text-sm text-muted-foreground" aria-live="polite">Página {{ pagina }} de {{ ultimaPagina }}</span>
            <BotonMarca variante="contorno" :disabled="pagina >= ultimaPagina || cargando" @click="pagina++">Siguiente</BotonMarca>
        </nav>
        <p v-if="total" class="text-xs text-muted-foreground">{{ total }} {{ total === 1 ? "resultado" : "resultados" }}</p>
    </div>
</template>

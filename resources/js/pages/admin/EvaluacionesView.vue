<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import ExportarBotones from "@/components/magnus/ExportarBotones.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({
    evaluaciones: Object,
    resumenTutores: Array,
    filtros: Object,
    tutores: Array,
});
const lista = useFiltrosLista({ ordenPorDefecto: "desc" });
const form = reactive({
    tutor_id: props.filtros?.tutor_id ?? "",
    puntuacion: props.filtros?.puntuacion ?? "",
    solo_con_comentario: props.filtros?.solo_con_comentario ?? "",
});
const filtrar = () =>
    router.get(
        "/admin/evaluaciones",
        { ...Object.fromEntries(Object.entries(form).filter(([, value]) => value !== "")), ...lista.parametros() },
        { preserveState: true, preserveScroll: true },
    );
const fecha = (valor) =>
    new Date(valor).toLocaleDateString("es-HN", {
        day: "2-digit",
        month: "2-digit",
        year: "numeric",
    });
</script>

<template>
    <div>
        <BandaMarca
            title="Evaluaciones"
            subtitle="Calificaciones y comentarios de las tutorías de su campus."
        />
        <section class="contenedor pagina space-y-6 pt-6">
            <ListaAnimada
                tag="section"
                v-if="resumenTutores?.length"
                class="grilla"
                aria-label="Promedio por tutor"
            >
                <article
                    v-for="(resumen, index) in resumenTutores"
                    :data-index="index"
                    :key="resumen.tutor_id"
                    class="tarjeta p-5"
                >
                    <h2 class="titulo-seccion">{{ resumen.tutor }}</h2>
                    <p
                        class="mt-2 text-amber-600"
                        :aria-label="`Promedio ${resumen.promedio} de 5 estrellas`"
                    >
                        ★ {{ resumen.promedio }} / 5
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ resumen.cantidad }}
                        {{ resumen.cantidad === 1 ? "evaluación" : "evaluaciones" }}
                    </p>
                </article>
            </ListaAnimada>

            <FiltroLista
                :buscar="lista.buscar.value"
                :orden="lista.orden.value"
                etiqueta="Buscar evaluaciones"
                placeholder="Buscar por tutor, estudiante, clase o comentario"
                @buscar="lista.alEscribir"
                @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
            />
            <div class="flex justify-end"><ExportarBotones tipo="evaluaciones" :filtros="filtros" /></div>

            <form class="tarjeta filtros p-5" @submit.prevent="filtrar">
      <NotaFormulario />
                <SelectMarca
                    v-model="form.tutor_id"
                    label="Tutor"
                    clearable todos="Todos los tutores"
                    :items="
                        (tutores ?? []).map((tutor) => ({
                            title: tutor.nombre,
                            value: String(tutor.id),
                        }))
                    "
                />
                <SelectMarca
                    v-model="form.puntuacion"
                    label="Estrellas"
                    clearable todos="Todas las calificaciones"
                    :items="
                        [1, 2, 3, 4, 5].map((n) => ({ title: `${n} estrellas`, value: String(n) }))
                    "
                />
                <SelectMarca
                    v-model="form.solo_con_comentario"
                    label="Comentarios"
                    clearable todos="Con y sin comentario"
                    :items="[{ title: 'Solo con comentario', value: '1' }]"
                />
                <BotonMarca type="submit" variante="contorno">Filtrar</BotonMarca>
            </form>

            <CargaLista>
                <ListaAnimada
                    v-if="evaluaciones?.data?.length"
                    tag="section"
                    class="grilla"
                    aria-label="Evaluaciones"
                >
                    <article
                        v-for="(item, index) in evaluaciones.data"
                        :data-index="index"
                        :key="item.id"
                        class="tarjeta min-w-0 break-words p-5"
                    >
                        <p class="text-xs text-muted-foreground">{{ fecha(item.created_at) }}</p>
                        <h2 class="titulo-seccion mt-2">
                            {{ item.tutor.name }} · {{ item.puntuacion }} de 5 estrellas
                        </h2>
                        <p class="mt-2 text-sm">
                            {{ item.estudiante.name }} · {{ item.materia.nombre }}
                        </p>
                        <p v-if="item.comentario" class="info-suave mt-3">{{ item.comentario }}</p>
                        <p v-else class="mt-3 text-sm text-muted-foreground">Sin comentario</p>
                    </article>
                </ListaAnimada>
                <EstadoVacio v-else mascota="pulgar" texto="No hay evaluaciones con esos filtros." />
            </CargaLista>
            <PaginacionPanel :links="evaluaciones?.meta?.links" />
        </section>
    </div>
</template>

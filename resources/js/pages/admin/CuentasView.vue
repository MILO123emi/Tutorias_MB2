<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { nextTick, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import UserAvatar from "@/components/UserAvatar.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

const props = defineProps({ cuentas: Object, estado: String });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const estados = [
    { value: "PENDIENTE", title: "Pendientes" },
    { value: "APROBADA", title: "Aprobadas" },
    { value: "RECHAZADA", title: "Rechazadas" },
];
const categorias = [
    { value: "FOTO", title: "Foto" },
    { value: "NUMERO_CUENTA", title: "Número de cuenta" },
    { value: "CAMPUS", title: "Campus" },
    { value: "DATOS", title: "Datos personales" },
    { value: "OTRO", title: "Otro" },
];
const seleccionada = ref(null);
const form = useForm({ categoria_motivo: null, motivo: "" });
const aprobando = ref(false);
let botonRechazo;
const fecha = new Intl.DateTimeFormat("es-HN", {
    dateStyle: "medium",
    timeStyle: "short",
    timeZone: "America/Tegucigalpa",
});
// Al cambiar de pestaña se conservan la búsqueda y el orden.
function filtrar(estado) {
    const params = Object.fromEntries(new URL(page.url, "http://x").searchParams);
    delete params.page;
    router.get("/admin/cuentas", { ...params, estado }, { preserveScroll: true });
}
function aprobar(id) {
    router.post(
        "/admin/cuentas/" + id + "/aprobar",
        {},
        {
            preserveScroll: true,
            onStart: () => {
                aprobando.value = true;
            },
            onFinish: () => {
                aprobando.value = false;
            },
        },
    );
}
function abrir(cuenta, evento) {
    botonRechazo = evento.currentTarget;
    form.reset();
    form.clearErrors();
    seleccionada.value = cuenta;
}
async function cerrar() {
    seleccionada.value = null;
    await nextTick();
    if (botonRechazo?.isConnected) botonRechazo.focus();
    else document.getElementById("contenido")?.focus();
}
function rechazar() {
    form.post("/admin/cuentas/" + seleccionada.value.id + "/rechazar", {
        preserveScroll: true,
        onSuccess: cerrar,
        onError: (errors) => {
            if (errors.general) cerrar();
        },
    });
}
</script>

<template>
    <div>
        <BandaMarca title="Cuentas" subtitle="Revise las solicitudes de registro." />
        <section class="contenedor pagina pt-6">
            <nav
                v-if="page.props.rol?.es_admin"
                aria-label="Estado de cuenta"
                class="mb-4 flex flex-wrap gap-2"
            >
                <BotonMarca
                    v-for="tab in estados"
                    :key="tab.value"
                    :aria-pressed="tab.value === estado"
                    :variante="tab.value === estado ? 'primario' : 'contorno'"
                    @click="filtrar(tab.value)"
                >
                    {{ tab.title }}
                </BotonMarca>
            </nav>
            <p v-if="page.props.errors?.general" role="alert" class="campo-error mb-4">
                {{ page.props.errors.general }}
            </p>
            <FiltroLista
                :buscar="lista.buscar.value"
                :orden="lista.orden.value"
                etiqueta="Buscar cuentas"
                placeholder="Buscar por nombre, correo o número de cuenta"
                :opciones="[{ title: 'Más antiguas', value: 'asc' }, { title: 'Más recientes', value: 'desc' }]"
                @buscar="lista.alEscribir"
                @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
            />
            <CargaLista>
                <ListaAnimada
                    v-if="cuentas.data.length"
                    tag="section"
                    class="grilla"
                    aria-label="Cuentas"
                >
                    <article
                        v-for="(cuenta, index) in cuentas.data"
                        :data-index="index"
                        :key="cuenta.id"
                        class="tarjeta min-w-0 p-5"
                        data-enter
                    >
                        <div class="flex items-center gap-3">
                            <UserAvatar :size="56" :src="cuenta.foto_url" :nombre="cuenta.name" />
                            <div class="min-w-0 break-words">
                                <h2 class="titulo-seccion">{{ cuenta.name }}</h2>
                                <p class="text-sm">{{ cuenta.email }}</p>
                            </div>
                        </div>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div>
                                <dt class="font-semibold">Número de cuenta</dt>
                                <dd>{{ cuenta.numero_cuenta || "Sin número" }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Campus</dt>
                                <dd>{{ cuenta.campus?.nombre || "Sin campus" }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Carrera</dt>
                                <dd>{{ cuenta.carrera?.nombre || "Sin carrera" }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold">Solicitada</dt>
                                <dd>
                                    <time
                                        v-if="cuenta.revision_solicitada_at"
                                        :datetime="cuenta.revision_solicitada_at"
                                    >
                                        {{
                                            fecha.format(new Date(cuenta.revision_solicitada_at))
                                        }} </time
                                    ><span v-else>Sin fecha</span>
                                </dd>
                            </div>
                        </dl>
                        <div v-if="estado === 'PENDIENTE'" class="mt-4 flex flex-wrap gap-2">
                            <BotonMarca :cargando="aprobando" @click="aprobar(cuenta.id)"
                                >Aprobar</BotonMarca
                            >
                            <BotonMarca variante="peligro" @click="abrir(cuenta, $event)"
                                >Rechazar</BotonMarca
                            >
                        </div>
                    </article>
                </ListaAnimada>
                <EstadoVacio
                    v-else
                    mascota="pulgar"
                    :texto="
                        lista.hayFiltros()
                            ? 'No se encontraron cuentas con esa búsqueda.'
                            : estado === 'PENDIENTE'
                              ? 'No hay cuentas pendientes de su campus.'
                              : 'No hay cuentas en este estado.'
                    "
                />
            </CargaLista>
            <PaginacionPanel :links="cuentas.meta?.links" />
        </section>
        <DialogoMarca
            :model-value="!!seleccionada"
            titulo="Rechazar cuenta"
            :descripcion="seleccionada?.name"
            @update:model-value="!$event && cerrar()"
        >
            <form class="space-y-4" @submit.prevent="rechazar">
      <NotaFormulario />
                <SelectMarca
                    v-model="form.categoria_motivo"
                    label="Categoría del motivo"
                    :items="categorias"
                    :error-messages="form.errors.categoria_motivo"
                />
                <CampoMarca
                    v-model="form.motivo"
                    textarea
                    label="Motivo"
                    rows="4"
                    minlength="10"
                    maxlength="500"
                    required
                    :error-messages="form.errors.motivo"
                    hint="Escriba entre 10 y 500 caracteres."
                />
                <div class="acciones-dialogo">
                    <BotonMarca type="button" variante="contorno" @click="cerrar"
                        >Volver</BotonMarca
                    >
                    <BotonMarca type="submit" variante="peligro" :cargando="form.processing"
                        >Rechazar cuenta</BotonMarca
                    >
                </div>
            </form>
        </DialogoMarca>
    </div>
</template>

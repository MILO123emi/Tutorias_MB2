<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import CampoClave from "@/components/magnus/CampoClave.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

defineProps({ administradores: Object, campus: Array });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const cambiando = ref(false);
// El principal elige campus y tipo. El admin de campus crea solo admins de su campus.
const esPrincipal = computed(() => !!page.props.rol?.es_admin_principal);
const campusPropio = computed(() => page.props.auth?.user?.campus?.nombre);
const tipos = [
    { value: "CAMPUS", title: "Administrador de campus" },
    { value: "PRINCIPAL", title: "Administrador principal" },
];
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    rol: "ADMIN",
    tipo: "CAMPUS",
    campus_id: null,
});
function crear() {
    form.transform(({ tipo, ...datos }) =>
        esPrincipal.value ? { ...datos, es_admin_principal: tipo === "PRINCIPAL" } : { ...datos, campus_id: null },
    ).post("/admin/administradores", {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset("password", "password_confirmation"),
    });
}

// Desactivar pide confirmación; activar va directo.
const aDesactivar = ref(null);
const confirmacionAbierta = computed({
    get: () => !!aDesactivar.value,
    set: (abierta) => {
        if (!abierta) aDesactivar.value = null;
    },
});
function cambiarEstado(persona, activar) {
    const url = `/admin/administradores/${persona.id}${activar ? "/activar" : ""}`;
    const opciones = {
        preserveScroll: true,
        onStart: () => (cambiando.value = true),
        onFinish: () => {
            cambiando.value = false;
            aDesactivar.value = null;
        },
    };
    activar ? router.post(url, {}, opciones) : router.delete(url, opciones);
}

// Cambiar el rol de principal también pide confirmación.
const aCambiarRol = ref(null);
const rolAbierto = computed({
    get: () => !!aCambiarRol.value,
    set: (abierta) => {
        if (!abierta) aCambiarRol.value = null;
    },
});
function cambiarRol(persona) {
    router.post(
        `/admin/administradores/${persona.id}/principal`,
        { es_admin_principal: !persona.es_admin_principal },
        {
            preserveScroll: true,
            onStart: () => (cambiando.value = true),
            onFinish: () => {
                cambiando.value = false;
                aCambiarRol.value = null;
            },
        },
    );
}
</script>

<template>
    <div>
        <BandaMarca title="Administradores" subtitle="Cree cuentas de administración." />
        <section class="contenedor pagina space-y-6 pt-6">
            <p v-if="page.props.errors?.general || page.props.errors?.es_admin_principal" role="alert" class="campo-error">
                {{ page.props.errors.general || page.props.errors.es_admin_principal }}
            </p>
            <form class="tarjeta space-y-4 p-5" @submit.prevent="crear">
      <NotaFormulario />
                <h2 class="titulo-seccion">Crear administrador</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <CampoMarca
                        v-model="form.name"
                        label="Nombre completo"
                        required
                        maxlength="255"
                        :error-messages="form.errors.name"
                    />
                    <CampoMarca
                        v-model="form.email"
                        label="Correo electrónico"
                        type="email"
                        required
                        maxlength="255"
                        :error-messages="form.errors.email"
                    />
                    <CampoClave
                        v-model="form.password"
                        label="Contraseña"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        hint="Mínimo 8 caracteres."
                        :error-messages="form.errors.password"
                    />
                    <CampoClave
                        v-model="form.password_confirmation"
                        label="Confirme la contraseña"
                        autocomplete="new-password"
                        required
                        minlength="8"
                    />
                    <SelectMarca required
                        v-if="esPrincipal"
                        v-model="form.tipo"
                        label="Tipo de administrador"
                        :items="tipos"
                        :error-messages="form.errors.es_admin_principal || form.errors.rol"
                    />
                    <SelectMarca required
                        v-if="esPrincipal"
                        v-model="form.campus_id"
                        label="Campus (obligatorio)"
                        :items="campus"
                        item-title="nombre"
                        item-value="id"
                        :error-messages="form.errors.campus_id"
                    />
                </div>
                <p v-if="!esPrincipal && campusPropio" class="info-suave text-sm">
                    El nuevo administrador quedará en su campus: {{ campusPropio }}.
                </p>
                <p v-if="esPrincipal && form.tipo === 'PRINCIPAL'" class="info-suave text-sm">
                    Un administrador principal ve todo el programa y puede crear y desactivar
                    administradores.
                </p>
                <BotonMarca type="submit" :cargando="form.processing">
                    {{ form.processing ? "Creando…" : "Crear administrador" }}
                </BotonMarca>
            </form>
            <FiltroLista
                :buscar="lista.buscar.value"
                :orden="lista.orden.value"
                etiqueta="Buscar administradores"
                placeholder="Buscar por nombre o correo"
                :opciones="[{ title: 'Más antiguos', value: 'asc' }, { title: 'Más recientes', value: 'desc' }]"
                @buscar="lista.alEscribir"
                @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
            />
            <CargaLista>
                <ListaAnimada
                    v-if="administradores.data.length"
                    tag="section"
                    class="grilla"
                    aria-label="Administradores"
                >
                    <article
                        v-for="(persona, index) in administradores.data"
                        :data-index="index"
                        :key="persona.id"
                        class="tarjeta min-w-0 break-words p-5"
                    >
                        <h2 class="titulo-seccion">{{ persona.name }}</h2>
                        <p>{{ persona.email }}</p>
                        <p>{{ persona.campus?.nombre || "Todos los campus" }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="chip" :class="{ on: persona.es_admin_principal }">{{
                                persona.es_admin_principal ? "Principal" : "Admin de campus"
                            }}</span>
                            <span class="chip">{{ persona.activo ? "Activo" : "Inactivo" }}</span>
                        </div>
                        <div v-if="esPrincipal" class="mt-4 flex flex-wrap gap-2">
                            <template v-if="!persona.es_admin_principal">
                                <BotonMarca
                                    v-if="persona.activo"
                                    variante="peligro"
                                    @click="aDesactivar = persona"
                                    >Desactivar</BotonMarca
                                >
                                <BotonMarca v-else variante="contorno" :cargando="cambiando" @click="cambiarEstado(persona, true)"
                                    >Activar</BotonMarca
                                >
                            </template>
                            <BotonMarca v-if="persona.activo" variante="contorno" @click="aCambiarRol = persona">
                                {{ persona.es_admin_principal ? "Quitar principal" : "Hacer principal" }}
                            </BotonMarca>
                        </div>
                    </article>
                </ListaAnimada>
                <EstadoVacio
                    v-else
                    mascota="pulgar"
                    :texto="lista.hayFiltros() ? 'No se encontraron administradores con esa búsqueda.' : 'Todavía no hay administradores.'"
                />
            </CargaLista>
            <PaginacionPanel :links="administradores.meta?.links" />
        </section>

        <DialogoMarca
            v-model="confirmacionAbierta"
            titulo="Desactivar administrador"
            :descripcion="`${aDesactivar?.name} no podrá iniciar sesión. Puede activarlo de nuevo cuando lo necesite.`"
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="confirmacionAbierta = false">Cancelar</BotonMarca>
                <BotonMarca variante="peligro" :cargando="cambiando" @click="cambiarEstado(aDesactivar, false)">Desactivar</BotonMarca>
            </div>
        </DialogoMarca>

        <DialogoMarca
            v-model="rolAbierto"
            :titulo="aCambiarRol?.es_admin_principal ? 'Quitar rol de principal' : 'Hacer administrador principal'"
            :descripcion="
                aCambiarRol?.es_admin_principal
                    ? `${aCambiarRol?.name} dejará de ver todo el programa y quedará como administrador de su campus.`
                    : `${aCambiarRol?.name} verá todo el programa: todos los campus, y podrá crear y desactivar administradores.`
            "
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="rolAbierto = false">Cancelar</BotonMarca>
                <BotonMarca :cargando="cambiando" @click="cambiarRol(aCambiarRol)">
                    {{ aCambiarRol?.es_admin_principal ? "Quitar principal" : "Hacer principal" }}
                </BotonMarca>
            </div>
        </DialogoMarca>
    </div>
</template>

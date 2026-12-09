<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, ref } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import { Info } from "@lucide/vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import CampoClave from "@/components/magnus/CampoClave.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

defineProps({ validadores: Object });
const page = usePage();
const lista = useFiltrosLista({ ordenPorDefecto: "asc" });
const campusPropio = computed(() => page.props.auth?.user?.campus?.nombre);
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
});
function crear() {
    form.post("/admin/validadores", {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset("password", "password_confirmation"),
    });
}
const estado = useForm({});
// Desactivar pide confirmación, igual que con los administradores; activar va directo.
const aDesactivar = ref(null);
const confirmacionAbierta = computed({
    get: () => !!aDesactivar.value,
    set: (abierta) => {
        if (!abierta) aDesactivar.value = null;
    },
});
function cambiarActivo(persona) {
    if (persona.activo) aDesactivar.value = persona;
    else estado.post(`/admin/validadores/${persona.id}/activar`, { preserveScroll: true });
}
function desactivar() {
    estado.delete(`/admin/validadores/${aDesactivar.value.id}`, {
        preserveScroll: true,
        onFinish: () => (aDesactivar.value = null),
    });
}

// El admin escribe la contraseña nueva del validador.
const aCambiar = ref(null);
const claveForm = useForm({ password: "", password_confirmation: "" });
const dialogoClave = computed({
    get: () => !!aCambiar.value,
    set: (abierto) => {
        if (!abierto) aCambiar.value = null;
    },
});
function abrirClave(persona) {
    claveForm.reset();
    claveForm.clearErrors();
    aCambiar.value = persona;
}
function cambiarClave() {
    claveForm.post(`/admin/validadores/${aCambiar.value.id}/restablecer-clave`, {
        preserveScroll: true,
        onSuccess: () => {
            aCambiar.value = null;
            claveForm.reset();
        },
    });
}
</script>

<template>
    <div>
        <BandaMarca title="Validadores" subtitle="Cree cuentas para revisar cuentas y fotos." />
        <section class="contenedor pagina space-y-6 pt-6">
            <p v-if="page.props.errors?.general" role="alert" class="campo-error">
                {{ page.props.errors.general }}
            </p>
            <form class="tarjeta space-y-4 p-5" @submit.prevent="crear">
      <NotaFormulario />
                <h2 class="titulo-seccion">Crear validador</h2>
                <p class="info-suave flex gap-2 text-sm">
                    <Info :size="18" class="mt-0.5 shrink-0" aria-hidden="true" />
                    <span>
                        Es una cuenta temporal de trabajo. Use un correo nuevo, distinto al del
                        becado: si ese correo ya tiene una cuenta, el sistema no permite crearla.
                        El correo no necesita verificación.
                        <template v-if="campusPropio">
                            El validador queda en el campus {{ campusPropio }}.
                        </template>
                    </span>
                </p>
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
                        label="Correo de la cuenta temporal"
                        type="email"
                        required
                        maxlength="255"
                        placeholder="validador1@unicah.edu"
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
                </div>
                <p v-if="form.errors.campus_id" role="alert" class="campo-error">
                    {{ form.errors.campus_id }}
                </p>
                <BotonMarca type="submit" :cargando="form.processing">
                    {{ form.processing ? "Creando…" : "Crear validador" }}
                </BotonMarca>
            </form>
            <FiltroLista
                :buscar="lista.buscar.value"
                :orden="lista.orden.value"
                etiqueta="Buscar validadores"
                placeholder="Buscar por nombre o correo"
                :opciones="[{ title: 'Más antiguos', value: 'asc' }, { title: 'Más recientes', value: 'desc' }]"
                @buscar="lista.alEscribir"
                @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
            />
            <CargaLista>
                <ListaAnimada
                    v-if="validadores.data.length"
                    tag="section"
                    class="grilla"
                    aria-label="Validadores"
                >
                    <article
                        v-for="(persona, index) in validadores.data"
                        :data-index="index"
                        :key="persona.id"
                        class="tarjeta min-w-0 break-words p-5"
                    >
                        <h2 class="titulo-seccion">{{ persona.name }}</h2>
                        <p>{{ persona.email }}</p>
                        <p>{{ persona.campus?.nombre || "Sin campus" }}</p>
                        <span class="chip mt-2">{{ persona.activo ? "Activo" : "Inactivo" }}</span>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <BotonMarca
                                :variante="persona.activo ? 'peligro' : 'contorno'"
                                :cargando="estado.processing"
                                @click="cambiarActivo(persona)"
                                >{{ persona.activo ? "Desactivar" : "Activar" }}</BotonMarca
                            >
                            <BotonMarca variante="contorno" @click="abrirClave(persona)"
                                >Cambiar contraseña</BotonMarca
                            >
                        </div>
                    </article>
                </ListaAnimada>
                <EstadoVacio
                    v-else
                    mascota="pulgar"
                    :texto="lista.hayFiltros() ? 'No se encontraron validadores con esa búsqueda.' : 'Todavía no hay validadores.'"
                />
            </CargaLista>
            <PaginacionPanel :links="validadores.meta?.links" />
        </section>

        <DialogoMarca
            v-model="confirmacionAbierta"
            titulo="Desactivar validador"
            :descripcion="`${aDesactivar?.name} no podrá iniciar sesión y se cerrarán sus sesiones abiertas. Puede activarlo de nuevo cuando lo necesite.`"
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="confirmacionAbierta = false">Cancelar</BotonMarca>
                <BotonMarca variante="peligro" :cargando="estado.processing" @click="desactivar">Desactivar</BotonMarca>
            </div>
        </DialogoMarca>

        <DialogoMarca
            v-model="dialogoClave"
            :titulo="`Cambiar contraseña de ${aCambiar?.name ?? ''}`"
            descripcion="Escriba la contraseña nueva y entréguesela al validador. La contraseña anterior deja de funcionar y se cierran sus sesiones abiertas."
        >
            <form class="grid gap-4" @submit.prevent="cambiarClave">
      <NotaFormulario />
                <CampoClave
                    v-model="claveForm.password"
                    label="Contraseña nueva"
                    autocomplete="new-password"
                    required
                    minlength="8"
                    hint="Mínimo 8 caracteres."
                    :error-messages="claveForm.errors.password"
                />
                <CampoClave
                    v-model="claveForm.password_confirmation"
                    label="Confirme la contraseña nueva"
                    autocomplete="new-password"
                    required
                    minlength="8"
                />
                <div class="acciones-dialogo">
                    <BotonMarca variante="contorno" @click="dialogoClave = false">Cancelar</BotonMarca>
                    <BotonMarca type="submit" :cargando="claveForm.processing">
                        {{ claveForm.processing ? "Guardando…" : "Guardar contraseña" }}
                    </BotonMarca>
                </div>
            </form>
        </DialogoMarca>
    </div>
</template>

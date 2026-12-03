<script setup>
import { router, useForm, usePage } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { Copy, Eye, EyeOff } from "@lucide/vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";

const props = defineProps({ validadores: Object, campus: Array, claveValidador: Object });
const page = usePage();
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    campus_id: null,
});
const confirmacion = ref(null);
const confirmacionAbierta = computed({
    get: () => !!confirmacion.value,
    set: (abierta) => {
        if (!abierta) confirmacion.value = null;
    },
});
const claveAbierta = ref(false);
const mostrarClave = ref(false);
const copiada = ref(false);
watch(
    () => props.claveValidador,
    (clave) => {
        if (clave?.password) {
            mostrarClave.value = false;
            copiada.value = false;
            claveAbierta.value = true;
        }
    },
    { immediate: true },
);
function crear() {
    form.post("/admin/validadores", {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => form.reset("password", "password_confirmation"),
    });
}
function cambiarActivo(persona) {
    const url = `/admin/validadores/${persona.id}`;
    if (persona.activo) form.delete(url, { preserveScroll: true });
    else form.post(`${url}/activar`, { preserveScroll: true });
}
function restablecerClave() {
    if (!confirmacion.value) return;
    router.post(
        `/admin/validadores/${confirmacion.value.id}/restablecer-clave`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                confirmacion.value = null;
            },
        },
    );
}
async function copiarClave() {
    await navigator.clipboard.writeText(props.claveValidador.password);
    copiada.value = true;
}
</script>

<template>
    <div>
        <BandaMarca title="Validadores" subtitle="Creá cuentas para revisar cuentas y fotos." />
        <section class="contenedor pagina space-y-6 pt-6">
            <p v-if="page.props.errors?.general" role="alert" class="campo-error">
                {{ page.props.errors.general }}
            </p>
            <form class="tarjeta space-y-4 p-5" @submit.prevent="crear">
                <h2 class="titulo-seccion">Crear validador</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <CampoMarca
                        v-model="form.name"
                        label="Nombre"
                        required
                        maxlength="255"
                        :error-messages="form.errors.name"
                    />
                    <CampoMarca
                        v-model="form.email"
                        label="Correo"
                        type="email"
                        required
                        maxlength="255"
                        :error-messages="form.errors.email"
                    />
                    <CampoMarca
                        v-model="form.password"
                        label="Contraseña"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="8"
                        :error-messages="form.errors.password"
                    />
                    <CampoMarca
                        v-model="form.password_confirmation"
                        label="Confirmá la contraseña"
                        type="password"
                        autocomplete="new-password"
                        required
                        minlength="8"
                    />
                    <SelectMarca
                        v-if="page.props.rol?.es_admin_principal"
                        v-model="form.campus_id"
                        label="Campus (obligatorio)"
                        :items="campus.map((c) => ({ title: c.nombre, value: c.id }))"
                        :error-messages="form.errors.campus_id"
                    />
                </div>
                <BotonMarca type="submit" :disabled="form.processing">Crear validador</BotonMarca>
            </form>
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
                        <p>{{ persona.activo ? "Activo" : "Inactivo" }}</p>
                        <BotonMarca
                            class="mt-3"
                            :variante="persona.activo ? 'peligro' : 'contorno'"
                            :disabled="form.processing"
                            @click="cambiarActivo(persona)"
                            >{{ persona.activo ? "Desactivar" : "Activar" }}</BotonMarca
                        >
                        <BotonMarca
                            class="mt-3 sm:ml-2"
                            variante="contorno"
                            @click="confirmacion = persona"
                            >Restablecer contraseña</BotonMarca
                        >
                    </article>
                </ListaAnimada>
                <EstadoVacio v-else mascota="pulgar" texto="Todavía no hay validadores." />
            </CargaLista>
            <PaginacionPanel :links="validadores.meta?.links" />
        </section>

        <DialogoMarca
            v-model="confirmacionAbierta"
            titulo="Restablecer contraseña"
            :descripcion="`La clave actual va a dejar de funcionar. ¿Querés generar una nueva para ${confirmacion?.name}?`"
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="confirmacionAbierta = false"
                    >Cancelar</BotonMarca
                >
                <BotonMarca @click="restablecerClave">Restablecer contraseña</BotonMarca>
            </div>
        </DialogoMarca>

        <DialogoMarca
            v-model="claveAbierta"
            :titulo="`Clave nueva para ${props.claveValidador?.nombre}`"
            descripcion="Anotala o copiala ahora. Cuando cerrés esta ventana no se puede volver a ver."
        >
            <div class="flex items-center gap-2">
                <output
                    class="min-w-0 flex-1 break-all rounded-md border bg-muted p-3 font-mono text-center text-lg"
                    aria-label="Nueva contraseña"
                    >{{ mostrarClave ? props.claveValidador?.password : "••••••••••••" }}</output
                >
                <button
                    type="button"
                    class="boton-marca btn-contorno size-10"
                    :aria-label="mostrarClave ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    :aria-pressed="mostrarClave"
                    @click="mostrarClave = !mostrarClave"
                >
                    <EyeOff v-if="mostrarClave" :size="18" /><Eye v-else :size="18" />
                </button>
                <button
                    type="button"
                    class="boton-marca btn-contorno size-10"
                    aria-label="Copiar contraseña"
                    @click="copiarClave"
                >
                    <Copy :size="18" />
                </button>
            </div>
            <p v-if="copiada" role="status" class="text-sm">Contraseña copiada.</p>
            <div class="acciones-dialogo">
                <BotonMarca @click="claveAbierta = false">Cerrar</BotonMarca>
            </div>
        </DialogoMarca>
    </div>
</template>

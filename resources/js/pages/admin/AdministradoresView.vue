<script setup>
import { computed, ref } from "vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";

defineProps({ administradores: Object, campus: Array });
const page = usePage();
const roles = [{ value: "ADMIN", title: "Administrador" }];
const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    rol: "ADMIN",
    campus_id: null,
});
function crear() {
    form.post("/admin/administradores", {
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
    const opciones = { preserveScroll: true, onFinish: () => (aDesactivar.value = null) };
    activar ? router.post(url, {}, opciones) : router.delete(url, opciones);
}
</script>

<template>
    <div>
        <BandaMarca title="Administradores" subtitle="Creá cuentas de administración." />
        <section class="contenedor pagina space-y-6 pt-6">
            <p v-if="page.props.errors?.general" role="alert" class="campo-error">
                {{ page.props.errors.general }}
            </p>
            <form class="tarjeta space-y-4 p-5" @submit.prevent="crear">
                <h2 class="titulo-seccion">Crear cuenta</h2>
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
                        v-model="form.rol"
                        label="Rol"
                        :items="roles"
                        :error-messages="form.errors.rol"
                    />
                    <SelectMarca
                        v-if="page.props.rol?.es_admin_principal"
                        v-model="form.campus_id"
                        label="Campus (obligatorio)"
                        :items="campus"
                        item-title="nombre"
                        item-value="id"
                        :error-messages="form.errors.campus_id"
                    />
                </div>
                <BotonMarca type="submit" :disabled="form.processing">Crear</BotonMarca>
            </form>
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
                        <span class="chip mt-2">{{ persona.activo ? "Activo" : "Inactivo" }}</span>
                        <div
                            v-if="page.props.rol?.es_admin_principal && !persona.es_admin_principal"
                            class="mt-4 flex gap-2"
                        >
                            <BotonMarca
                                v-if="persona.activo"
                                variante="peligro"
                                @click="aDesactivar = persona"
                                >Desactivar</BotonMarca
                            >
                            <BotonMarca v-else variante="contorno" @click="cambiarEstado(persona, true)"
                                >Activar</BotonMarca
                            >
                        </div>
                    </article>
                </ListaAnimada>
                <EstadoVacio v-else mascota="pulgar" texto="Todavía no hay administradores." />
            </CargaLista>
            <PaginacionPanel :links="administradores.meta?.links" />
        </section>

        <DialogoMarca
            v-model="confirmacionAbierta"
            titulo="Desactivar administrador"
            :descripcion="`${aDesactivar?.name} ya no va a poder entrar. Podés activarlo de nuevo cuando quieras.`"
        >
            <div class="acciones-dialogo">
                <BotonMarca variante="contorno" @click="confirmacionAbierta = false">Cancelar</BotonMarca>
                <BotonMarca variante="peligro" @click="cambiarEstado(aDesactivar, false)">Desactivar</BotonMarca>
            </div>
        </DialogoMarca>
    </div>
</template>

<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { onBeforeUnmount, ref } from "vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import { store } from "@/routes/registro/completar";

interface Carrera {
    id: number;
    nombre: string;
}
interface Campus {
    id: number;
    nombre: string;
    ciudad: string;
}
defineProps<{ correo: string; carreras: Carrera[]; campus: Campus[] }>();
defineOptions({
    layout: { title: "Complete su perfil", description: "Últimos datos para crear su cuenta" },
});
const form = useForm({
    name: "",
    carrera_id: "",
    campus_id: "",
    numero_cuenta: "",
    foto: null as File | null,
    telefono: "",
    password: "",
    password_confirmation: "",
});
const vistaPrevia = ref("");
function liberarFoto() {
    if (vistaPrevia.value) URL.revokeObjectURL(vistaPrevia.value);
    vistaPrevia.value = "";
}
function seleccionarFoto(event: Event) {
    liberarFoto();
    form.clearErrors("foto");
    const input = event.target as HTMLInputElement;
    const foto = input.files?.[0] ?? null;
    form.foto = null;
    if (foto && foto.size > 4 * 1024 * 1024) {
        form.setError("foto", "La foto debe pesar como máximo 4 MB.");
        input.value = "";
        return;
    }
    form.foto = foto;
    if (foto) vistaPrevia.value = URL.createObjectURL(foto);
}
function enviar() {
    if (!form.foto || form.errors.foto) return;
    form.post(store().url, { onFinish: () => form.reset("password", "password_confirmation") });
}
onBeforeUnmount(liberarFoto);
</script>

<template>
    <div class="auth-fields min-w-0">
        <Head title="Completar registro" />
        <p class="mb-4 break-words text-center text-sm text-muted-foreground">{{ correo }}</p>
        <form class="flex min-w-0 flex-col gap-5" @submit.prevent="enviar">
      <NotaFormulario />
            <SelectMarca required
                v-model="form.campus_id"
                label="Campus"
                :items="
                    campus.map((c) => ({ title: `${c.nombre} · ${c.ciudad}`, value: String(c.id) }))
                "
                placeholder="Elija su campus"
                :error-messages="form.errors.campus_id"
            />
            <CampoMarca
                v-model="form.numero_cuenta"
                label="Número de cuenta"
                required
                inputmode="numeric"
                pattern="[0-9]{13}"
                minlength="13"
                maxlength="13"
                hint="Ingrese los 13 dígitos, sin espacios ni guiones."
                :error-messages="form.errors.numero_cuenta"
            />
            <CampoMarca
                label="Foto de perfil"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                required
                hint="JPG, PNG o WebP. Máximo 4 MB. Revise el tamaño antes de enviar."
                :error-messages="form.errors.foto"
                @change="seleccionarFoto"
            />
            <figure v-if="vistaPrevia" class="flex items-center gap-3">
                <img
                    :src="vistaPrevia"
                    alt="Vista previa de su foto de perfil"
                    class="size-20 rounded-2xl object-cover"
                />
                <figcaption class="text-sm text-muted-foreground">
                    Esta foto se enviará a revisión.
                </figcaption>
            </figure>
            <CampoMarca
                v-model="form.name"
                label="Nombre completo"
                required
                autocomplete="name"
                maxlength="255"
                placeholder="Nombre y apellido"
                :error-messages="form.errors.name"
            />
            <SelectMarca required
                v-model="form.carrera_id"
                label="Carrera"
                :items="carreras.map((c) => ({ title: c.nombre, value: String(c.id) }))"
                placeholder="Elija su carrera"
                :error-messages="form.errors.carrera_id"
            />
            <CampoMarca
                v-model="form.telefono"
                label="Teléfono"
                type="tel"
                required
                autocomplete="tel"
                inputmode="numeric"
                maxlength="9"
                placeholder="9999-9999"
                hint="8 dígitos, por ejemplo 9988-7766"
                :error-messages="form.errors.telefono"
            />
            <CampoMarca
                v-model="form.password"
                label="Contraseña"
                type="password"
                required
                autocomplete="new-password"
                minlength="8"
                hint="Use al menos 8 caracteres."
                :error-messages="form.errors.password"
            />
            <CampoMarca
                v-model="form.password_confirmation"
                label="Confirme su contraseña"
                type="password"
                required
                autocomplete="new-password"
                minlength="8"
                :error-messages="form.errors.password_confirmation"
            />
            <BotonMarca
                type="submit"
                class="w-full"
                :disabled="form.processing || !!form.errors.foto"
                >{{ form.processing ? "Creando cuenta…" : "Crear cuenta" }}</BotonMarca
            >
        </form>
    </div>
</template>

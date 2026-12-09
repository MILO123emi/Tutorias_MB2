<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Head, router, useForm, usePage } from "@inertiajs/vue3";
import { computed, onBeforeUnmount, ref } from "vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import Avatar from "@/components/magnus/Avatar.vue";
import { logout } from "@/routes";
import { reenviar } from "@/routes/cuenta";

const props = defineProps<{
    usuario: {
        estado_cuenta: string;
        name: string;
        numero_cuenta: string | null;
        campus_id: number | null;
        foto_url: string | null;
        revision_solicitada_at: string | null;
    };
    validacion: { motivo: string | null; categoria_motivo: string | null } | null;
    campus: { id: number; nombre: string; ciudad: string }[];
}>();
const page = usePage();
const form = useForm({
    campus_id: props.usuario.campus_id ? String(props.usuario.campus_id) : "",
    numero_cuenta: props.usuario.numero_cuenta ?? "",
    foto: null as File | null,
    name: props.usuario.name,
});
const rechazada = computed(() => props.usuario.estado_cuenta === "RECHAZADA");
const categorias: Record<string, string> = {
    FOTO: "Foto",
    NUMERO_CUENTA: "Número de cuenta",
    CAMPUS: "Campus",
    DATOS: "Datos personales",
    OTRO: "Otro",
};
const categoria = computed(
    () => categorias[props.validacion?.categoria_motivo ?? "OTRO"] ?? "Otro",
);
const fecha = computed(() =>
    props.usuario.revision_solicitada_at
        ? new Intl.DateTimeFormat("es-HN", {
              dateStyle: "long",
              timeStyle: "short",
              timeZone: "America/Tegucigalpa",
          }).format(new Date(props.usuario.revision_solicitada_at))
        : null,
);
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
    if (form.errors.foto) return;
    form.transform(({ foto, ...datos }) => (foto ? { ...datos, foto } : datos)).post(
        reenviar().url,
        {
            onSuccess: () => {
                form.reset("foto");
                liberarFoto();
            },
        },
    );
}
onBeforeUnmount(liberarFoto);
</script>

<template>
    <div>
        <Head title="Estado de cuenta" />
        <BandaMarca
            :title="rechazada ? 'Su cuenta necesita correcciones' : 'Su cuenta está en revisión'"
            :subtitle="
                rechazada
                    ? 'Corrija los datos indicados y reenvíe su solicitud.'
                    : 'Le avisaremos cuando revisemos sus datos.'
            "
        />
        <section class="contenedor pagina pt-6">
            <div class="mx-auto max-w-2xl space-y-6">
                <article class="tarjeta min-w-0 space-y-4 break-words p-5 sm:p-7">
                    <span class="chip">{{ rechazada ? "Rechazada" : "Pendiente" }}</span>
                    <h2 class="titulo-seccion">{{ usuario.name }}</h2>
                    <p v-if="!rechazada">
                        Su campus está revisando su cuenta. Por ahora, espere la respuesta antes de
                        reservar tutorías.
                    </p>
                    <p v-if="fecha && !rechazada" class="text-sm text-muted-foreground">
                        Solicitud enviada:
                        <time :datetime="usuario.revision_solicitada_at ?? undefined">{{
                            fecha
                        }}</time>
                    </p>
                    <div v-if="rechazada" class="info-suave space-y-2">
                        <span class="chip">{{ categoria }}</span>
                        <p>
                            {{
                                validacion?.motivo ||
                                "Revise sus datos antes de reenviar la solicitud."
                            }}
                        </p>
                    </div>
                </article>
                <p v-if="page.props.errors?.general" role="alert" class="campo-error">
                    {{ page.props.errors.general }}
                </p>
                <form
                    v-if="rechazada"
                    class="tarjeta min-w-0 space-y-5 p-5 sm:p-7"
                    @submit.prevent="enviar"
                >
      <NotaFormulario />
                    <h2 class="titulo-seccion">Corrija su solicitud</h2>
                    <CampoMarca
                        v-model="form.name"
                        label="Nombre completo"
                        autocomplete="name"
                        required
                        maxlength="255"
                        :error-messages="form.errors.name"
                    />
                    <SelectMarca
                        v-model="form.campus_id"
                        label="Campus"
                        :items="
                            campus.map((c) => ({
                                title: `${c.nombre} · ${c.ciudad}`,
                                value: String(c.id),
                            }))
                        "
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
                        hint="JPG, PNG o WebP. Máximo 4 MB. Si no elige otra, se conserva su foto actual."
                        :error-messages="form.errors.foto"
                        @change="seleccionarFoto"
                    />
                    <figure class="flex items-center gap-3">
                        <Avatar
                            :size="80"
                            :src="vistaPrevia || usuario.foto_url || ''"
                            :nombre="usuario.name"
                        />
                        <figcaption class="text-sm text-muted-foreground">
                            {{ vistaPrevia ? "Vista previa de su nueva foto" : "Su foto actual" }}
                        </figcaption>
                    </figure>
                    <BotonMarca
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="form.processing || !!form.errors.foto"
                        >{{ form.processing ? "Enviando…" : "Reenviar a revisión" }}</BotonMarca
                    >
                </form>
                <BotonMarca
                    variante="contorno"
                    class="w-full sm:w-auto"
                    @click="router.post(logout().url)"
                    >Cerrar sesión</BotonMarca
                >
            </div>
        </section>
    </div>
</template>

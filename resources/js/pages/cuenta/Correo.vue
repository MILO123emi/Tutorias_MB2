<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Head, router, useForm } from "@inertiajs/vue3";
import { onBeforeUnmount, ref } from "vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";

const props = defineProps<{ correo: string; reenviarEnSegundos: number }>();

const enviado = ref(false);
const espera = ref(0);
let reloj: ReturnType<typeof setInterval> | undefined;

const pedir = useForm({ codigo: "" });
const verificar = useForm({ codigo: "" });

function iniciarEspera() {
    espera.value = props.reenviarEnSegundos;
    clearInterval(reloj);
    reloj = setInterval(() => {
        espera.value -= 1;
        if (espera.value <= 0) clearInterval(reloj);
    }, 1000);
}

function enviarCodigo() {
    verificar.clearErrors();
    pedir.post("/cuenta/correo/enviar-codigo", {
        preserveScroll: true,
        onSuccess: () => {
            enviado.value = true;
            iniciarEspera();
        },
        onError: (errores) => verificar.setError("codigo", errores.codigo ?? "No se pudo enviar el código."),
    });
}

function confirmar() {
    verificar.post("/cuenta/correo/verificar");
}

onBeforeUnmount(() => clearInterval(reloj));
</script>

<template>
    <div>
        <Head title="Confirme su correo" />
        <BandaMarca
            title="Confirme su correo"
            subtitle="Una vez al año le pedimos confirmar que su correo sigue siendo suyo."
        />
        <section class="contenedor pagina pt-6">
            <div class="mx-auto max-w-2xl space-y-6">
                <article class="tarjeta min-w-0 space-y-4 break-words p-5 sm:p-7">
                    <span class="chip">Confirmación anual</span>
                    <h2 class="titulo-seccion">{{ correo }}</h2>
                    <p>
                        Le enviaremos un código de 6 dígitos a este correo. Escríbalo aquí para seguir
                        usando Magnus Academy.
                    </p>
                    <BotonMarca
                        type="button"
                        class="w-full sm:w-auto"
                        :disabled="pedir.processing || espera > 0"
                        @click="enviarCodigo"
                        >{{
                            pedir.processing
                                ? "Enviando…"
                                : espera > 0
                                  ? `Reenviar en ${espera} s`
                                  : enviado
                                    ? "Reenviar código"
                                    : "Enviar código"
                        }}</BotonMarca
                    >
                </article>
                <form
                    v-if="enviado"
                    class="tarjeta min-w-0 space-y-5 p-5 sm:p-7"
                    @submit.prevent="confirmar"
                >
      <NotaFormulario />
                    <p class="break-words text-sm">Enviamos el código a {{ correo }}. Si no llega en unos minutos, revise la carpeta de spam y que el correo esté bien escrito.</p>
                    <h2 class="titulo-seccion">Escriba el código</h2>
                    <CampoMarca
                        v-model="verificar.codigo"
                        label="Código de 6 dígitos"
                        required
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        minlength="6"
                        maxlength="6"
                        hint="El código vence en 15 minutos."
                        :error-messages="verificar.errors.codigo"
                    />
                    <BotonMarca
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="verificar.processing || verificar.codigo.length !== 6"
                        >{{ verificar.processing ? "Confirmando…" : "Confirmar correo" }}</BotonMarca
                    >
                </form>
                <p v-else-if="pedir.errors.codigo" role="alert" class="campo-error">
                    {{ pedir.errors.codigo }}
                </p>
                <BotonMarca
                    variante="contorno"
                    class="w-full sm:w-auto"
                    @click="router.post('/logout')"
                    >Cerrar sesión</BotonMarca
                >
            </div>
        </section>
    </div>
</template>

<script setup lang="ts">
import { Head, Link, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import { ArrowLeft, Download, FileText, Smartphone } from "@lucide/vue";
import LogoMagnus from "@/components/LogoMagnus.vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";

defineProps<{
    videoUrl: string | null;
    manuales: { rol: string; url: string }[];
    apkDisponible: boolean;
}>();

const page = usePage();
const aviso = computed(() => (page.props.flash as { aviso?: string | null } | undefined)?.aviso);
const apkVersion = computed(() => page.props.apkVersion as string | undefined);
const inicio = computed(() => (page.props.auth?.user ? "/dashboard" : "/"));

const preguntas = [
    {
        p: "¿Cómo inicio sesión?",
        r: "Escriba su correo institucional y su contraseña en la pantalla de inicio de sesión. Si aún no tiene cuenta, elija «Crear cuenta»: le enviaremos un código a su correo y después podrá completar sus datos.",
    },
    {
        p: "¿Qué hago si olvidé mi contraseña?",
        r: "En la pantalla de inicio de sesión elija «¿Olvidó su contraseña?», escriba su correo y siga las instrucciones que le llegarán.",
    },
    {
        p: "¿Por qué me piden confirmar mi correo cada año?",
        r: "Es una medida de seguridad. Una vez al año le enviamos un código de 6 dígitos a su correo; escríbalo cuando el sistema se lo pida y podrá seguir usando la plataforma con normalidad.",
    },
    {
        p: "¿Cómo pido una tutoría?",
        r: "Entre a «Explorar», busque la materia que necesita, elija un tutor y un horario disponible, y envíe su solicitud. Recibirá un aviso cuando se confirme.",
    },
];
</script>

<template>
    <div>
        <Head title="Ayuda" />
        <a href="#ayuda" class="skip-link">Ir al contenido</a>
        <header class="welcome-nav contenedor">
            <Link href="/" class="flex items-center gap-2 font-extrabold"
                ><LogoMagnus :size="42" />Magnus Academy</Link
            >
            <Link :href="inicio" class="boton-marca btn-contorno"
                ><ArrowLeft :size="18" />{{ page.props.auth?.user ? "Volver a mi espacio" : "Volver al inicio" }}</Link
            >
        </header>
        <main id="ayuda">
            <BandaMarca
                title="Ayuda"
                subtitle="Video, manuales, la app para Android y respuestas a las dudas más comunes."
            />
            <section class="contenedor pagina space-y-8 pt-6">
                <p v-if="aviso" role="status" class="info-suave">{{ aviso }}</p>

                <article class="tarjeta space-y-4 p-5 sm:p-7">
                    <h2 class="titulo-seccion">Video tutorial</h2>
                    <div v-if="videoUrl" class="aspect-video w-full overflow-hidden rounded-xl">
                        <iframe
                            :src="videoUrl"
                            title="Video tutorial de Magnus Academy"
                            class="h-full w-full"
                            allow="accelerometer; encrypted-media; picture-in-picture"
                            allowfullscreen
                            loading="lazy"
                        />
                    </div>
                    <p v-else class="info-suave">Video en preparación.</p>
                </article>

                <article class="tarjeta space-y-4 p-5 sm:p-7">
                    <h2 class="titulo-seccion">Manuales de usuario</h2>
                    <ul v-if="manuales.length" class="grid gap-3 sm:grid-cols-2">
                        <li v-for="m in manuales" :key="m.rol">
                            <a :href="m.url" download class="boton-marca btn-contorno w-full"
                                ><FileText :size="18" />Manual del {{ m.rol.toLowerCase() }}</a
                            >
                        </li>
                    </ul>
                    <p v-else class="text-muted-foreground">Los manuales estarán disponibles pronto.</p>
                </article>

                <article class="tarjeta space-y-4 p-5 sm:p-7">
                    <h2 class="titulo-seccion">Aplicación para Android</h2>
                    <p>
                        Use Magnus Academy desde su celular.
                        <span v-if="apkVersion">Versión {{ apkVersion }}.</span>
                    </p>
                    <a v-if="apkDisponible" href="/descargar-app" class="boton-marca btn-primario"
                        ><Download :size="18" />Descargar la app para Android</a
                    >
                    <p v-else class="info-suave">
                        <Smartphone :size="18" class="mr-2 inline" />La aplicación estará disponible
                        pronto.
                    </p>
                </article>

                <article class="tarjeta space-y-4 p-5 sm:p-7">
                    <h2 class="titulo-seccion">Preguntas frecuentes</h2>
                    <div class="space-y-3">
                        <details v-for="q in preguntas" :key="q.p" class="rounded-xl border p-4">
                            <summary class="cursor-pointer font-bold">{{ q.p }}</summary>
                            <p class="mt-3 text-muted-foreground">{{ q.r }}</p>
                        </details>
                    </div>
                </article>
            </section>
        </main>
    </div>
</template>

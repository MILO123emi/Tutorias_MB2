<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ref } from "vue";
import { Search, CalendarDays, GraduationCap, ArrowRight, Download } from "@lucide/vue";
import { dashboard, login } from "@/routes";
import LogoMagnus from "@/components/LogoMagnus.vue";
import PalabrasEntrada from "@/components/magnus/PalabrasEntrada.vue";
import Mascota from "@/components/magnus/Mascota.vue";
import ShinyText from "@/components/bits/ShinyText.vue";
import { useMotion } from "@/composables/useMotion";
const root = ref<HTMLElement>();
useMotion(root);
</script>
<template>
  <div ref="root">
    <Head title="Magnus Academy" /><a href="#bienvenida" class="skip-link">Ir al contenido</a>
    <header class="welcome-nav contenedor">
      <Link href="/" class="flex items-center gap-2 font-extrabold"
        ><LogoMagnus :size="42" />Magnus Academy</Link
      >
      <nav class="flex flex-wrap items-center gap-3" aria-label="Acceso">
        <Link href="/ayuda" class="boton-marca btn-contorno">Ayuda</Link
        ><Link v-if="$page.props.auth.user" :href="dashboard()" class="boton-marca btn-primario"
          >Mi espacio<ArrowRight :size="18" /></Link
        ><template v-else
          ><Link :href="login()" class="boton-marca btn-contorno">Iniciar sesión</Link
          ><Link href="/registro" class="boton-marca btn-sol">Crear cuenta</Link></template
        >
      </nav>
    </header>
    <main id="bienvenida">
      <section class="banda-marca welcome-hero">
        <div class="contenedor grid items-center gap-8 lg:grid-cols-2">
          <div>
            <p class="marca-ceja" data-enter>Tutorías de becados · UNICAH</p>
            <h1 class="mt-5">
              <PalabrasEntrada texto="Su próxima materia," /><br /><PalabrasEntrada
                texto="con más confianza."
              />
            </h1>
            <p class="mt-6 max-w-lg text-lg text-blue-100" data-enter>
              En <ShinyText>Magnus Academy</ShinyText> usted conecta con estudiantes que le ayudan a
              entender. Elija un tutor, encuentre su horario y aprenda en comunidad.
            </p>
            <div class="mt-8 flex flex-wrap gap-3" data-enter>
              <Link
                :href="$page.props.auth.user ? dashboard() : login()"
                class="boton-marca btn-sol"
                >Encontrar mi tutor<ArrowRight :size="18"
              /></Link>
              <a href="/descargar-app" class="boton-marca btn-vidrio"
                ><Download :size="18" />Descargar la app para Android<span v-if="$page.props.apkVersion">
                  · v{{ $page.props.apkVersion }}</span
                ></a
              >
            </div>
          </div>
          <Mascota tipo="feliz" flotar class="welcome-mascota" />
        </div>
      </section>
      <section class="contenedor welcome-pasos py-16">
        <p class="marca-ceja text-primary">Un paso a la vez</p>
        <h2 class="mt-3 text-3xl font-extrabold">Así empieza su próxima tutoría</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <Search class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">01</span>
            <h3 class="mt-5 text-lg font-extrabold">Encuentre apoyo</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Busque tutores por materia, carrera y modalidad.
            </p>
          </article>
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <CalendarDays class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">02</span>
            <h3 class="mt-5 text-lg font-extrabold">Elija su horario</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Consulte los bloques disponibles y envíe su solicitud.
            </p>
          </article>
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <GraduationCap class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">03</span>
            <h3 class="mt-5 text-lg font-extrabold">Aprenda y comparta</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Asista a su tutoría y cuéntenos cómo le fue.
            </p>
          </article>
        </div>
      </section>
    </main>
    <footer
      class="contenedor flex flex-wrap items-center justify-between gap-4 border-t py-8 text-sm text-muted-foreground"
    >
      <span>Magnus Academy · Tutorías de becados</span
      ><!-- El logo tiene letras azul oscuro: la tarjeta blanca lo deja legible en ambos temas. --><img
        src="/images/logo-unicah.png"
        alt="Universidad Católica de Honduras"
        class="h-24 w-auto rounded-xl bg-white object-contain shadow-sm"
      />
    </footer>
  </div>
</template>

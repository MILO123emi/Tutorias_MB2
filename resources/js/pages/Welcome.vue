<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { ref } from "vue";
import { Search, CalendarDays, GraduationCap, ArrowRight } from "@lucide/vue";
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
        <Link v-if="$page.props.auth.user" :href="dashboard()" class="boton-marca btn-primario"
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
              <PalabrasEntrada texto="Tu próxima materia," /><br /><PalabrasEntrada
                texto="con más confianza."
              />
            </h1>
            <p class="mt-6 max-w-lg text-lg text-blue-100" data-enter>
              En <ShinyText>Magnus Academy</ShinyText> conectás con estudiantes que te ayudan a
              entender. Elegí un tutor, encontrá tu horario y aprendé en comunidad.
            </p>
            <div class="mt-8" data-enter>
              <Link
                :href="$page.props.auth.user ? dashboard() : login()"
                class="boton-marca btn-sol"
                >Encontrar mi tutor<ArrowRight :size="18"
              /></Link>
            </div>
          </div>
          <Mascota tipo="feliz" flotar class="welcome-mascota" />
        </div>
      </section>
      <section class="contenedor welcome-pasos py-16">
        <p class="marca-ceja text-primary">Un paso a la vez</p>
        <h2 class="mt-3 text-3xl font-extrabold">Así empieza tu próxima tutoría</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <Search class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">01</span>
            <h3 class="mt-5 text-lg font-extrabold">Encontrá apoyo</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Buscá tutores por materia, carrera y modalidad.
            </p>
          </article>
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <CalendarDays class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">02</span>
            <h3 class="mt-5 text-lg font-extrabold">Elegí tu horario</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Consultá los bloques disponibles y enviá tu solicitud.
            </p>
          </article>
          <article class="tarjeta paso-bienvenida p-6" data-enter>
            <GraduationCap class="text-primary" :size="28" />
            <span class="paso-numero" aria-hidden="true">03</span>
            <h3 class="mt-5 text-lg font-extrabold">Aprendé y compartí</h3>
            <p class="mt-3 text-sm text-muted-foreground">
              Asistí a tu tutoría y contanos cómo te fue.
            </p>
          </article>
        </div>
      </section>
    </main>
    <footer
      class="contenedor flex flex-wrap items-center justify-between gap-4 border-t py-8 text-sm text-muted-foreground"
    >
      <span>Magnus Academy · Tutorías de becados</span
      ><img src="/images/unicah.png" alt="UNICAH" class="h-20 w-auto object-contain" />
    </footer>
  </div>
</template>

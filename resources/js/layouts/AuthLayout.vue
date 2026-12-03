<script setup lang="ts">
import { computed, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { Moon, Sun } from "@lucide/vue";
import { useAppearance } from "@/composables/useAppearance";
import LogoMagnus from "@/components/LogoMagnus.vue";
import PalabrasEntrada from "@/components/magnus/PalabrasEntrada.vue";
import Mascota from "@/components/magnus/Mascota.vue";
import { useMotion } from "@/composables/useMotion";
withDefaults(defineProps<{ title?: string; description?: string }>(), {
  title: "",
  description: "",
});
const { resolvedAppearance, updateAppearance } = useAppearance();
const modoSiguiente = computed(() => resolvedAppearance.value === "dark" ? "light" : "dark");
const nombreTema = computed(() =>
  modoSiguiente.value === "dark" ? "Cambiar a modo oscuro" : "Cambiar a modo claro",
);
const root = ref<HTMLElement>();
useMotion(root);
const page = usePage();
const registro = computed(() => page.component.includes("registro"));
</script>
<template>
  <main ref="root" class="auth-magnus">
    <section class="auth-brand banda-marca">
      <Link href="/" class="flex items-center gap-3 text-xl font-extrabold"
        ><LogoMagnus :size="52" />Magnus Academy</Link
      >
      <div class="my-auto py-10">
        <p class="marca-ceja">Tutorías de becados · UNICAH</p>
        <h2 class="mt-4 max-w-md text-4xl font-extrabold">
          <PalabrasEntrada texto="Aprender juntos nos lleva" />{{ " " }}
          <span class="auth-highlight"><PalabrasEntrada texto="más lejos." /></span>
        </h2>
        <p class="mt-5 max-w-sm text-blue-100">
          Encuentre apoyo para sus materias o comparta lo que sabe con otros estudiantes.
        </p>
        <Mascota :tipo="registro ? 'saludo' : 'feliz'" flotar class="mt-6" />
      </div>
      <img
        src="/images/logo_unicah_blanco.png"
        alt="UNICAH"
        class="h-14 w-auto self-start object-contain"
      />
    </section>
    <section class="auth-form">
      <button
        type="button"
        class="auth-theme"
        :aria-label="nombreTema"
        :title="nombreTema"
        @click="updateAppearance(modoSiguiente)"
      >
        <Sun v-if="resolvedAppearance === 'dark'" :size="20" aria-hidden="true" />
        <Moon v-else :size="20" aria-hidden="true" />
      </button>
      <Link href="/" class="mb-8 flex items-center gap-2 font-extrabold lg:hidden"
        ><LogoMagnus :size="40" />Magnus Academy</Link
      >
      <div class="w-full max-w-md">
        <p class="marca-ceja text-primary">Su comunidad universitaria</p>
        <h1 class="mt-3 text-3xl font-extrabold"><PalabrasEntrada :texto="title" /></h1>
        <p v-if="description" class="mt-3 mb-8 text-sm text-muted-foreground">{{ description }}</p>
        <slot />
      </div>
    </section>
  </main>
</template>

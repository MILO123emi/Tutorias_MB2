<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import { useCurrentUrl } from "@/composables/useCurrentUrl";
import { toUrl } from "@/lib/utils";
import { edit as editAppearance } from "@/routes/appearance";
import { edit as editProfile } from "@/routes/profile";
import { edit as editSecurity } from "@/routes/security";
import type { NavItem } from "@/types";

const sidebarNavItems: NavItem[] = [
  {
    title: "Perfil",
    href: editProfile(),
  },
  {
    title: "Seguridad",
    href: editSecurity(),
  },
  {
    title: "Apariencia",
    href: editAppearance(),
  },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
  <div>
    <BandaMarca
      title="Configuración"
      subtitle="Tu perfil, tu seguridad y tu forma de ver Magnus."
    />
    <div class="contenedor contenido-flotante pb-12">
      <div class="tarjeta p-5 md:p-8">
        <nav class="tab-bar mb-8" aria-label="Configuración" style="--tabs: 3">
          <span
            class="tab-indicator"
            :style="{
              transform: `translateX(${
                Math.max(
                  0,
                  sidebarNavItems.findIndex((item) => isCurrentOrParentUrl(item.href)),
                ) * 100
              }%)`,
            }"
            aria-hidden="true"
          /><Link
            v-for="item in sidebarNavItems"
            :key="toUrl(item.href)"
            :href="item.href"
            class="relative z-1 flex min-h-11 flex-1 items-center justify-center rounded-xl px-2 text-sm font-bold"
            :class="{ 'text-[#0F1B3D]': isCurrentOrParentUrl(item.href) }"
            :aria-current="isCurrentOrParentUrl(item.href) ? 'page' : undefined"
            >{{ item.title }}</Link
          >
        </nav>
        <section class="mx-auto max-w-2xl space-y-10"><slot /></section>
      </div>
    </div>
  </div>
</template>

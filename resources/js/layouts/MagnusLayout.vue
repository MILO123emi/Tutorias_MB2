<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
  BookOpen,
  CalendarDays,
  Clock3,
  GraduationCap,
  LayoutDashboard,
  Image,
  ClipboardList,
  History,
  Settings,
  LogOut,
  Search,
  Menu,
  Sun,
  Moon,
  X,
} from "@lucide/vue";
import LogoMagnus from "@/components/LogoMagnus.vue";
import Avatar from "@/components/magnus/Avatar.vue";
import { Toaster } from "@/components/ui/sonner";
import { useMotion } from "@/composables/useMotion";
import { useAppearance } from "@/composables/useAppearance";
const page = usePage();
const { resolvedAppearance, updateAppearance } = useAppearance();
const root = ref<HTMLElement>();
const { enter, stop } = useMotion(root);
const open = ref(false);
const rol = computed(
  () => page.props.rol as { es_admin?: boolean; es_observador?: boolean; es_validador?: boolean; es_tutor?: boolean } | undefined,
);
const user = computed(() => page.props.auth.user);
const items = computed(() => {
  if (user.value.rol === "OBSERVADOR" || rol.value?.es_observador)
    return [
      { label: "Resumen", href: "/admin", icon: LayoutDashboard },
      { label: "No realizadas", href: "/admin/no-realizadas", icon: ClipboardList },
      { label: "Bitácora", href: "/admin/bitacora", icon: History },
    ];
  if (user.value.rol === "ADMIN" || rol.value?.es_admin)
    return [
      { label: "Resumen", href: "/admin", icon: LayoutDashboard },
      { label: "Postulaciones", href: "/admin/postulaciones", icon: GraduationCap },
      { label: "Fotos", href: "/admin/fotos", icon: Image },
      { label: "No realizadas", href: "/admin/no-realizadas", icon: ClipboardList },
      { label: "Bitácora", href: "/admin/bitacora", icon: History },
    ];
  return [
    ...(rol.value?.es_tutor
      ? [
          { label: "Agenda", href: "/tutor/agenda", icon: CalendarDays },
          { label: "Horarios", href: "/tutor/horarios", icon: Clock3 },
        ]
      : []),
    { label: "Explorar", href: "/estudiante/explorar", icon: Search },
    { label: "Mis tutorías", href: "/estudiante/mis-tutorias", icon: BookOpen },
    { label: "Postulación", href: "/estudiante/postulacion", icon: GraduationCap },
  ];
});
const current = computed(() => page.url.split("?")[0]);
const active = (href: string) =>
  href === "/estudiante/explorar"
    ? current.value.startsWith("/estudiante/tutores") || current.value === href
    : current.value === href;
const activeIndex = computed(() => items.value.findIndex((item) => active(item.href)));
watch(
  () => page.url,
  () => {
    open.value = false;
  },
);
</script>
<template>
  <div class="magnus-shell">
    <a href="#contenido" class="skip-link">Ir al contenido</a>
    <header class="mobile-top">
      <Link href="/dashboard" class="flex items-center gap-2 font-extrabold"
        ><LogoMagnus :size="34" />Magnus Academy</Link
      ><button
        class="boton-icono btn-vidrio"
        :aria-expanded="open"
        aria-controls="menu-magnus"
        :aria-label="open ? 'Cerrar menú' : 'Abrir menú'"
        @click="open = !open"
      >
        <X v-if="open" :size="22" /><Menu v-else :size="22" />
      </button>
    </header>
    <aside id="menu-magnus" class="magnus-sidebar" :class="{ abierto: open }">
      <Link href="/dashboard" class="marca-sidebar"
        ><LogoMagnus :size="48" /><span>Magnus<small>ACADEMY</small></span></Link
      >
      <p class="px-4 text-xs text-blue-200">Tu espacio para aprender</p>
      <nav class="sidebar-menu" aria-label="Menú principal">
        <span
          v-if="activeIndex >= 0"
          class="sidebar-indicator"
          :style="{ transform: `translateY(${activeIndex * 52}px)` }"
          aria-hidden="true"
        />
        <Link
          v-for="item in items"
          :key="item.href"
          :href="item.href"
          :aria-current="active(item.href) ? 'page' : undefined"
          class="sidebar-link"
          ><component :is="item.icon" :size="20" />{{ item.label }}</Link
        >
      </nav>
      <div class="sidebar-user">
        <Avatar :size="40" :src="String(user.foto_url || user.avatar || '')" :nombre="user.name" />
        <div class="min-w-0 flex-1">
          <p class="truncate font-bold">{{ user.name }}</p>
          <p class="truncate text-xs text-blue-200">{{ user.email }}</p>
        </div>
      </div>
      <button
        type="button"
        class="sidebar-link w-full"
        :aria-label="resolvedAppearance === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
        @click="updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark')"
      >
        <Sun v-if="resolvedAppearance === 'dark'" :size="20" />
        <Moon v-else :size="20" />
        {{ resolvedAppearance === 'dark' ? 'Modo claro' : 'Modo oscuro' }}
      </button>
      <Link
        href="/settings/profile"
        class="sidebar-link"
        :aria-current="current.startsWith('/settings/') ? 'page' : undefined"
        ><Settings :size="20" />Configuración</Link
      >
      <Link href="/logout" method="post" as="button" class="sidebar-link w-full"
        ><LogOut :size="20" />Cerrar sesión</Link
      >
      <img
        src="/images/logo_unicah_blanco.png"
        alt="UNICAH"
        class="mt-5 h-12 w-auto self-start object-contain"
      />
    </aside>
    <main id="contenido" ref="root" class="magnus-main" tabindex="-1">
      <Transition name="pagina" mode="out-in" @before-leave="stop" @after-enter="enter"
        ><div :key="page.component" class="min-w-0"><slot /></div
      ></Transition>
    </main>
    <nav
      class="mobile-bottom"
      aria-label="Accesos principales"
      :style="{ '--items': items.length }"
    >
      <span
        v-if="activeIndex >= 0"
        class="bottom-indicator"
        :style="{ transform: `translateX(${activeIndex * 100}%)` }"
        aria-hidden="true"
      /><Link
        v-for="item in items"
        :key="item.href"
        :href="item.href"
        :aria-current="active(item.href) ? 'page' : undefined"
        ><component :is="item.icon" :size="20" /><span>{{ item.label }}</span></Link
      >
    </nav>
    <Toaster />
  </div>
</template>

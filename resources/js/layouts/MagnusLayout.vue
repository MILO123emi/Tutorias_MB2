<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import {
  Bell,
  BookOpen,
  Building2,
  CalendarDays,
  Clock3,
  GraduationCap,
  LayoutDashboard,
  Image,
  ClipboardList,
  Star,
  Users,
  History,
  Settings,
  LogOut,
  Search,
  Menu,
  MessageSquareText,
  Ellipsis,
  CircleQuestionMark,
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
  () => page.props.rol as { es_admin?: boolean; es_validador?: boolean; es_tutor?: boolean } | undefined,
);
const user = computed(() => page.props.auth.user as unknown as { name: string; email: string; foto_url?: string; avatar?: string; rol: string; es_admin_principal?: boolean; campus?: { id: number; nombre: string } | null });
const avisosPendientes = computed(() => Number(page.props.avisosPendientes ?? 0));
const items = computed(() => {
  if (user.value.rol === "VALIDADOR")
    return [
      { label: "Cuentas", href: "/admin/cuentas", icon: ClipboardList },
      { label: "Fotos", href: "/admin/fotos", icon: Image },
      { label: "Ediciones de perfil", href: "/admin/ediciones-perfil", icon: Settings },
      { label: "Perfil", href: "/settings/profile", icon: Settings },
      { label: "Ayuda", href: "/ayuda", icon: CircleQuestionMark },
    ];
  if (user.value.rol === "ADMIN" || rol.value?.es_admin)
    return [
      { label: "Resumen", href: "/admin", icon: LayoutDashboard },
      ...(user.value.es_admin_principal ? [{ label: "Programa", href: "/admin/programa", icon: CalendarDays }] : []),
      { label: "Cuentas", href: "/admin/cuentas", icon: ClipboardList },
      { label: "Postulaciones", href: "/admin/postulaciones", icon: GraduationCap },
      { label: "Fotos", href: "/admin/fotos", icon: Image },
      { label: "No realizadas", href: "/admin/no-realizadas", icon: ClipboardList },
      { label: "Evaluaciones", href: "/admin/evaluaciones", icon: Star },
      { label: "Ediciones de perfil", href: "/admin/ediciones-perfil", icon: Settings },
      { label: "Buzón", href: "/admin/buzon", icon: MessageSquareText },
      { label: "Bitácora", href: "/admin/bitacora", icon: History },
      { label: "Usuarios", href: "/admin/usuarios", icon: Users },
      { label: "Validadores", href: "/admin/validadores", icon: ClipboardList },
      { label: "Administradores", href: "/admin/administradores", icon: Settings },
      ...(user.value.es_admin_principal ? [{ label: "Gestión académica", href: "/admin/catalogo", icon: BookOpen }] : []),
      { label: "Ayuda", href: "/ayuda", icon: CircleQuestionMark },
    ];
  return [
    ...(rol.value?.es_tutor
      ? [
          { label: "Agenda", href: "/tutor/agenda", icon: CalendarDays },
          { label: "Horarios", href: "/tutor/horarios", icon: Clock3 },
          { label: "Mis materias", href: "/tutor/materias", icon: GraduationCap },
        ]
      : []),
    { label: "Explorar", href: "/estudiante/explorar", icon: Search },
    { label: "Mis tutorías", href: "/estudiante/mis-tutorias", icon: BookOpen },
    { label: "Avisos", href: "/avisos", icon: Bell, contador: avisosPendientes.value },
    { label: "Postulación", href: "/estudiante/postulacion", icon: GraduationCap },
    { label: "Buzón", href: "/buzon", icon: MessageSquareText },
    { label: "Ayuda", href: "/ayuda", icon: CircleQuestionMark },
  ];
});
const current = computed(() => page.url.split("?")[0]);
const active = (href: string) =>
  href === "/estudiante/explorar"
    ? current.value.startsWith("/estudiante/tutores") || current.value === href
    : current.value === href;
// En el celular caben 5 accesos; si hay más, el resto queda en "Más".
const tieneMas = computed(() => !!(rol.value?.es_admin || rol.value?.es_validador) || items.value.length > 5);
const itemsMovil = computed(() => {
  if (rol.value?.es_admin) return items.value.slice(0, 3);
  if (!tieneMas.value) return items.value;
  // Si hay avisos sin ver, ese acceso no se esconde en "Más".
  const primeros = items.value.slice(0, 4);
  const avisos = items.value.find((item) => item.contador);
  return avisos && !primeros.includes(avisos) ? [...primeros.slice(0, 3), avisos] : primeros;
});
const activeIndex = computed(() => itemsMovil.value.findIndex((item) => active(item.href)));
watch(
  () => page.url,
  () => {
    open.value = false;
  },
);
// Con el menú abierto en el celular, la página de atrás no se desplaza y Esc lo cierra.
watch(open, (abierto) => document.documentElement.classList.toggle("menu-abierto", abierto));
const cerrarConEsc = (e: KeyboardEvent) => {
  if (e.key === "Escape") open.value = false;
};
onMounted(() => window.addEventListener("keydown", cerrarConEsc));
onBeforeUnmount(() => {
  window.removeEventListener("keydown", cerrarConEsc);
  document.documentElement.classList.remove("menu-abierto");
});
</script>
<template>
  <div class="magnus-shell">
    <a href="#contenido" class="skip-link">Ir al contenido</a>
    <header class="mobile-top">
      <Link href="/dashboard" class="flex min-w-0 items-center gap-2 font-extrabold"
        ><LogoMagnus :size="34" /><span class="min-w-0">Magnus Academy<small v-if="user?.campus?.nombre" class="block truncate text-[10px] font-medium opacity-80">Campus {{ user.campus.nombre }}</small></span></Link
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
    <div v-if="open" class="menu-fondo" aria-hidden="true" @click="open = false" />
    <aside id="menu-magnus" class="magnus-sidebar" :class="{ abierto: open }">
      <Link href="/dashboard" class="marca-sidebar"
        ><LogoMagnus :size="48" /><span>Magnus<small>ACADEMY</small></span></Link
      >
      <p v-if="user?.campus?.nombre" class="campus-sidebar mx-4 mb-1 w-fit rounded-full border border-white/20 px-3 py-1 text-xs text-blue-100">Campus {{ user.campus.nombre }}</p>
      <p class="px-4 text-xs text-blue-200">Su espacio para aprender</p>
      <nav class="sidebar-menu" aria-label="Menú principal">
        <Link
          v-for="item in items"
          :key="item.href"
          :href="item.href"
          :aria-current="active(item.href) ? 'page' : undefined"
          class="sidebar-link"
          ><component :is="item.icon" :size="20" />{{ item.label
          }}<span v-if="item.contador" class="contador-menu" :aria-label="`${item.contador} sin ver`">{{ item.contador }}</span></Link
        >
      </nav>
      <div class="sidebar-pie">
        <Link href="/settings/profile" class="sidebar-user" aria-label="Ver y editar mi perfil">
          <Avatar :size="40" :src="String(user.foto_url || user.avatar || '')" :nombre="user.name" />
          <div class="min-w-0 flex-1">
            <p class="truncate font-bold">{{ user.name }}</p>
            <p class="truncate text-xs text-blue-200">{{ user.email }}</p>
          </div>
        </Link>
        <Link
          href="/settings/profile"
          class="sidebar-link"
          :aria-current="current.startsWith('/settings/') ? 'page' : undefined"
          ><Settings :size="20" />Configuración y perfil</Link
        >
        <Link href="/logout" method="post" as="button" class="sidebar-link w-full"
          ><LogOut :size="20" />Cerrar sesión</Link
        >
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
      </div>
      <img
        src="/images/logo_unicah_blanco.png"
        alt="UNICAH"
        class="logo-unicah-sidebar mt-5 h-12 w-auto self-start object-contain"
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
      :style="{ '--items': itemsMovil.length + Number(tieneMas) }"
    >
      <span
        v-if="activeIndex >= 0"
        class="bottom-indicator"
        :style="{ transform: `translateX(${activeIndex * 100}%)` }"
        aria-hidden="true"
      /><Link
        v-for="item in itemsMovil"
        :key="item.href"
        :href="item.href"
        :aria-current="active(item.href) ? 'page' : undefined"
        ><span class="relative"><component :is="item.icon" :size="20" /><span v-if="item.contador" class="contador-menu contador-icono" :aria-label="`${item.contador} sin ver`">{{ item.contador }}</span></span><span>{{ item.label }}</span></Link
      >
      <button v-if="tieneMas" type="button" :aria-expanded="open" aria-controls="menu-magnus"
        @click="open = !open"><Ellipsis :size="20" /><span>Más</span></button>
    </nav>
    <Toaster />
  </div>
</template>

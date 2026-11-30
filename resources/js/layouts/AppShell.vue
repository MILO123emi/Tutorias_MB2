<script setup>
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useDisplay } from 'vuetify'
import LogoMagnus from '../components/LogoMagnus.vue'

const route = useRoute()
const router = useRouter()
const { mdAndUp } = useDisplay()

const MENUS = {
  estudiante: [
    { titulo: 'Inicio', icono: 'mdi-home-outline', activo: 'mdi-home', to: '/estudiante/inicio', match: ['/estudiante/inicio'] },
    { titulo: 'Explorar', icono: 'mdi-compass-outline', activo: 'mdi-compass', to: '/estudiante/explorar', match: ['/estudiante/explorar', '/estudiante/tutores', '/estudiante/confirmacion'] },
    { titulo: 'Mis tutorías', icono: 'mdi-calendar-check-outline', activo: 'mdi-calendar-check', to: '/estudiante/mis-tutorias', match: ['/estudiante/mis-tutorias'] },
    { titulo: 'Perfil', icono: 'mdi-account-outline', activo: 'mdi-account', to: '/estudiante/perfil', match: ['/estudiante/perfil'] },
  ],
  tutor: [
    { titulo: 'Agenda', icono: 'mdi-calendar-month-outline', activo: 'mdi-calendar-month', to: '/tutor/agenda', match: ['/tutor/agenda'] },
    { titulo: 'Horarios', icono: 'mdi-clock-outline', activo: 'mdi-clock', to: '/tutor/horarios', match: ['/tutor/horarios'] },
    { titulo: 'Perfil', icono: 'mdi-account-outline', activo: 'mdi-account', to: '/tutor/perfil', match: ['/tutor/perfil'] },
  ],
}

const rol = computed(() => (route.path.startsWith('/tutor') ? 'tutor' : 'estudiante'))
const items = computed(() => MENUS[rol.value])
const activo = (it) => it.match.some((p) => route.path.startsWith(p))
const cambiarRol = (r) => router.push(r === 'tutor' ? '/tutor/agenda' : '/estudiante/explorar')
</script>

<template>
  <v-app>
    <!-- Escritorio: menú lateral -->
    <aside v-if="mdAndUp" class="lateral">
      <div class="marca"><LogoMagnus :size="36" /><div>Magnus<small>ACADEMY</small></div></div>
      <router-link v-for="it in items" :key="it.to" :to="it.to" :class="{ activo: activo(it) }">
        <v-icon :icon="activo(it) ? it.activo : it.icono" size="22" />{{ it.titulo }}
      </router-link>
      <div class="mt-auto">
        <div class="text-caption t-muted mb-1 px-1">Ver como (solo maqueta)</div>
        <v-btn-toggle :model-value="rol" mandatory divided density="comfortable" color="#1240B5" class="w-100" @update:model-value="cambiarRol">
          <v-btn value="estudiante" class="flex-1-1 text-none" size="small">Estudiante</v-btn>
          <v-btn value="tutor" class="flex-1-1 text-none" size="small">Tutor</v-btn>
        </v-btn-toggle>
      </div>
    </aside>

    <v-main :class="{ 'principal-lateral': mdAndUp }">
      <router-view :key="route.path" />
    </v-main>

    <!-- Móvil: barra inferior como en la app -->
    <nav v-if="!mdAndUp" class="nav-inferior">
      <router-link v-for="it in items" :key="it.to" :to="it.to" :class="{ activo: activo(it) }">
        <span class="ind"><v-icon :icon="activo(it) ? it.activo : it.icono" size="24" /></span>{{ it.titulo }}
      </router-link>
    </nav>

    <v-menu v-if="!mdAndUp" :close-on-content-click="false" location="bottom end">
      <template #activator="{ props }">
        <button v-bind="props" class="btn-vidrio" style="position: fixed; top: 12px; right: 12px; z-index: 30; width: 36px; height: 36px" aria-label="Cambiar vista">
          <v-icon icon="mdi-swap-horizontal" size="18" />
        </button>
      </template>
      <v-card rounded="lg" class="pa-3">
        <div class="text-caption t-muted mb-2">Ver como (solo maqueta)</div>
        <v-btn-toggle :model-value="rol" mandatory divided color="#1240B5" @update:model-value="cambiarRol">
          <v-btn value="estudiante" size="small" class="text-none">Estudiante</v-btn>
          <v-btn value="tutor" size="small" class="text-none">Tutor</v-btn>
        </v-btn-toggle>
      </v-card>
    </v-menu>
  </v-app>
</template>

<!-- Estilos globales del diseño (colores, fuentes, encabezado, tarjetas, chips, botones y navegación). -->
<style>
/* Tipografía de la app: Plus Jakarta Sans (los mismos .ttf del proyecto móvil). */
@font-face { font-family: 'Plus Jakarta Sans'; font-weight: 400; font-display: swap; src: url('/fonts/jakarta_regular.ttf') format('truetype'); }
@font-face { font-family: 'Plus Jakarta Sans'; font-weight: 500; font-display: swap; src: url('/fonts/jakarta_medium.ttf') format('truetype'); }
@font-face { font-family: 'Plus Jakarta Sans'; font-weight: 600; font-display: swap; src: url('/fonts/jakarta_semibold.ttf') format('truetype'); }
@font-face { font-family: 'Plus Jakarta Sans'; font-weight: 700; font-display: swap; src: url('/fonts/jakarta_bold.ttf') format('truetype'); }
@font-face { font-family: 'Plus Jakarta Sans'; font-weight: 800; font-display: swap; src: url('/fonts/jakarta_extrabold.ttf') format('truetype'); }

:root {
  --noche: #071A4D; --oscuro: #0B2A7A; --primary: #1240B5; --vivo: #2F6BFF;
  --soft: #C3D3F7; --container: #EAF0FE; --accent: #FFC21F; --ambar: #FF9F1C;
  --accent-container: #FFF3CC; --warning-text: #7A4D00;
  --ink: #0F1B3D; --grey: #5A6478; --grey-light: #98A2B8; --borde: #D5DCEB; --line: #E6EBF5; --fondo: #F5F7FC;
  --sobre-azul: #D9E3FF; --rojo: #DC2626; --rojo-claro: #FEE2E2; --verde: #16A34A; --verde-claro: #DCFCE7;
  --lateral: 264px; --nav-h: 76px;
}
html, body, .v-application, .v-application [class*='text-'] { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, 'Segoe UI', sans-serif !important; }
body, .v-application { background: var(--fondo) !important; color: var(--ink); }
.v-application .v-btn, .v-application .v-field, .v-application .v-label { font-family: inherit !important; letter-spacing: 0; }

.contenedor { width: 100%; max-width: 1120px; margin: 0 auto; padding: 0 20px; }
.pagina { padding-bottom: calc(var(--nav-h) + 28px); }
@media (min-width: 960px) { .pagina { padding-bottom: 48px; } }

/* Encabezado: de azul noche (arriba) a azul vivo (abajo), brillo amarillo arriba a la derecha. */
.encabezado { position: relative; overflow: hidden; color: #fff; padding: 14px 0 40px;
  background: linear-gradient(180deg, var(--noche) 0%, var(--primary) 50%, var(--vivo) 100%); border-radius: 0 0 32px 32px; }
.encabezado.corto { padding-bottom: 24px; }
.encabezado::before { content: ''; position: absolute; width: 260px; height: 260px; border-radius: 50%; background: rgba(255, 194, 31, .35); top: -110px; right: -110px; }
.encabezado .enc-inner { position: relative; z-index: 1; }
.enc-fila { display: flex; align-items: center; gap: 12px; }
.enc-textos { flex: 1; min-width: 0; }
.enc-titulo { font-size: 24px; font-weight: 800; line-height: 1.25; margin: 0; }
.enc-sub { font-size: 14px; color: var(--sobre-azul); margin: 2px 0 0; }
@media (min-width: 960px) { .encabezado { padding-top: 28px; padding-bottom: 52px; } .enc-titulo { font-size: 28px; } }

.marca-blanca { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-weight: 700; font-size: 16px; }
.marca-blanca small { color: var(--accent); font-size: 11px; font-weight: 700; letter-spacing: .08em; }
.logo-vidrio { width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25); }

.btn-vidrio { width: 44px; height: 44px; border-radius: 50%; flex: none; display: grid; place-items: center; color: #fff; cursor: pointer;
  background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.25); transition: background .15s; }
.btn-vidrio:hover { background: rgba(255,255,255,.25); }
.pill-vidrio { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.2); }

/* Tarjeta que flota sobre el encabezado. */
.flotante { position: relative; z-index: 2; margin-top: -26px; }
.card-flotante { background: #fff; border-radius: 18px; box-shadow: 0 6px 18px rgba(18, 64, 181, .12); }

.tu-card { background: #fff; border: 1px solid var(--line); border-radius: 20px; }
.tu-card.clic { cursor: pointer; transition: transform .12s, box-shadow .12s; text-decoration: none; color: inherit; display: block; }
.tu-card.clic:hover { transform: translateY(-2px); box-shadow: 0 8px 22px rgba(18, 64, 181, .10); }
.info-suave { background: var(--container); color: var(--oscuro); border-radius: 12px; padding: 10px 14px; font-size: 13px; }
.seccion { font-size: 16px; font-weight: 800; margin: 0; }
.resumen { color: var(--grey); font-size: 13px; }

.foto-redonda { border-radius: 50%; background: var(--container); border: 2px solid var(--accent); display: grid; place-items: center; flex: none; color: var(--soft); overflow: hidden; }

/* Píldoras */
.pill { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 14px; white-space: nowrap; }
.pill-azul { background: var(--container); color: var(--primary); }
.pill-verde { background: var(--verde-claro); color: var(--verde); }
.pill-amarillo { background: var(--accent-container); color: var(--warning-text); }
.pill-rojo { background: var(--rojo-claro); color: var(--rojo); }
.pill-gris { background: var(--line); color: var(--grey); }
.pill-sol { background: linear-gradient(90deg, var(--accent), var(--ambar)); color: var(--ink); }

/* Chips de filtro: blancos con borde; marcados, azul con texto blanco. */
.chip-tu { display: inline-flex; align-items: center; gap: 6px; min-height: 36px; padding: 0 14px; border-radius: 18px; font: inherit; font-size: 13px; font-weight: 600;
  background: #fff; color: var(--ink); border: 1px solid var(--borde); cursor: pointer; white-space: nowrap; transition: all .12s; }
.chip-tu:hover { border-color: var(--primary); }
.chip-tu.on { background: var(--primary); color: #fff; border-color: var(--primary); }
.chip-materia { background: var(--container); border-color: transparent; color: var(--primary); cursor: default; min-height: 30px; font-size: 12px; }

/* Botones */
.btn-grad { background: linear-gradient(90deg, var(--primary), var(--vivo)) !important; color: #fff !important; border-radius: 16px !important; min-height: 52px; font-size: 16px; font-weight: 700; }
.btn-grad.v-btn--disabled { background: var(--borde) !important; color: #fff !important; opacity: 1; }
.btn-sol { background: linear-gradient(90deg, var(--accent), var(--ambar)) !important; color: var(--ink) !important; border-radius: 16px !important; min-height: 52px; font-size: 16px; font-weight: 700; }
.btn-contorno { border: 1.5px solid var(--primary) !important; color: var(--primary) !important; background: #fff !important; border-radius: 16px !important; min-height: 52px; font-size: 16px; }
.btn-chico { min-height: 36px !important; font-size: 12px !important; border-radius: 12px !important; padding: 0 12px !important; background: #fff !important; }
.btn-chico.rojo { border: 1px solid var(--rojo) !important; color: var(--rojo) !important; }
.btn-chico.azul { border: 1px solid var(--primary) !important; color: var(--primary) !important; }

/* Barra de acción fija abajo (perfil del tutor). */
.barra-accion { position: sticky; bottom: calc(var(--nav-h) + env(safe-area-inset-bottom, 0px)); z-index: 5; padding: 14px 20px; background: #fff;
  border-radius: 24px 24px 0 0; box-shadow: 0 -6px 20px rgba(18, 64, 181, .10); }
@media (min-width: 960px) { .barra-accion { position: static; padding: 0; box-shadow: none; background: transparent; border-radius: 0; } }

.vacio { display: flex; flex-direction: column; align-items: center; text-align: center; padding: 32px 16px; color: var(--grey); font-size: 14px; }
.vacio img { width: 160px; height: 160px; object-fit: contain; margin-bottom: 8px; }
.grilla { display: grid; gap: 12px; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); }
@media (max-width: 599px) { .grilla { grid-template-columns: 1fr; } }

/* Navegación */
.lateral { position: fixed; inset: 0 auto 0 0; width: var(--lateral); background: #fff; border-right: 1px solid var(--line); display: flex; flex-direction: column; padding: 24px 16px; z-index: 10; }
.lateral .marca { display: flex; align-items: center; gap: 10px; padding: 0 8px 24px; font-weight: 800; font-size: 18px; color: var(--oscuro); }
.lateral .marca small { display: block; color: var(--ambar); font-size: 11px; letter-spacing: .1em; font-weight: 700; margin-top: -2px; }
.lateral a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 14px; color: var(--grey); font-weight: 600; font-size: 14px; text-decoration: none; margin-bottom: 4px; }
.lateral a:hover { background: var(--fondo); }
.lateral a.activo { background: var(--accent-container); color: var(--primary); font-weight: 800; }
.principal-lateral { margin-left: var(--lateral); }
.nav-inferior { position: fixed; inset: auto 0 0 0; height: var(--nav-h); z-index: 20; display: flex; padding-bottom: env(safe-area-inset-bottom, 0px);
  background: #fff; border-radius: 26px 26px 0 0; box-shadow: 0 -4px 20px rgba(18, 64, 181, .12); }
.nav-inferior a { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; color: var(--grey); font-size: 12px; text-decoration: none; }
.nav-inferior .ind { width: 60px; height: 32px; border-radius: 16px; display: grid; place-items: center; }
.nav-inferior a.activo { color: var(--primary); font-weight: 800; }
.nav-inferior a.activo .ind { background: var(--accent-container); }

.t-primary { color: var(--primary); }
.t-muted { color: var(--grey); }
.btn-grad, .btn-sol, .btn-contorno, .btn-chico { text-transform: none; letter-spacing: 0; box-shadow: none !important; }
</style>

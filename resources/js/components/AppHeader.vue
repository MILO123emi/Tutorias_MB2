<script setup>
import LogoMagnus from './LogoMagnus.vue'
import { router } from '@inertiajs/vue3'
import { usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'

const props = defineProps({
  title: String,
  subtitle: String,
  back: { type: [Boolean, String], default: false }, // true = atrás; string = ruta
  brand: { type: Boolean, default: false }, // fila "Magnus ACADEMY" (solo en móvil; en escritorio está en el menú)
  corto: Boolean,
})

const volver = () => (typeof props.back === 'string' ? router.visit(props.back) : window.history.back())
const page = usePage()
const menuRol = computed(() => page.props.rol ?? {})
const flashSnack = ref({ abierto: false, texto: '', error: false })
watch(() => page.props.flash?.ok, (texto) => { if (texto) flashSnack.value = { abierto: true, texto, error: false } }, { immediate: true })
watch(() => page.props.errors?.general, (texto) => { if (texto) flashSnack.value = { abierto: true, texto, error: true } }, { immediate: true })
</script>

<template>
  <header class="encabezado" :class="{ corto }">
    <div class="contenedor enc-inner">
      <div v-if="brand" class="marca-blanca d-md-none">
        <span class="logo-vidrio"><LogoMagnus :size="20" /></span>Magnus<small>ACADEMY</small>
      </div>
      <div class="enc-fila">
        <button v-if="back" class="btn-vidrio" aria-label="Volver" @click="volver"><v-icon icon="mdi-chevron-left" size="24" /></button>
        <div class="enc-textos">
          <h1 class="enc-titulo">{{ title }}</h1>
          <p v-if="subtitle" class="enc-sub">{{ subtitle }}</p>
        </div>
        <slot name="acciones" />
      </div>
      <nav v-if="menuRol.es_admin || menuRol.es_tutor" class="enlaces-rol" aria-label="Navegación del rol">
        <template v-if="menuRol.es_admin"><a href="/admin" @click.prevent="router.visit('/admin')">Resumen</a><a href="/admin/postulaciones" @click.prevent="router.visit('/admin/postulaciones')">Postulaciones</a><a href="/admin/fotos" @click.prevent="router.visit('/admin/fotos')">Fotos</a><a href="/admin/no-realizadas" @click.prevent="router.visit('/admin/no-realizadas')">No realizadas</a><a href="/admin/bitacora" @click.prevent="router.visit('/admin/bitacora')">Bitácora</a></template>
        <template v-else><a href="/tutor/agenda" @click.prevent="router.visit('/tutor/agenda')">Agenda</a><a href="/tutor/horarios" @click.prevent="router.visit('/tutor/horarios')">Horarios</a><a href="/estudiante/explorar" @click.prevent="router.visit('/estudiante/explorar')">Explorar</a></template>
      </nav>
      <slot name="extra" />
    </div>
  </header>
  <v-snackbar v-model="flashSnack.abierto" timeout="3000" :color="flashSnack.error ? '#DC2626' : '#1240B5'" rounded="lg" role="status">{{ flashSnack.texto }}</v-snackbar>
  <div v-if="$slots.default" class="flotante">
    <div class="contenedor"><slot /></div>
  </div>
</template>

<style scoped>
.enlaces-rol { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
.enlaces-rol a { color: #fff; text-decoration: none; font-size: 12px; font-weight: 600; padding: 5px 10px; border: 1px solid rgba(255,255,255,.35); border-radius: 999px; }
</style>

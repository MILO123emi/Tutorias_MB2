<script setup>
import LogoMagnus from './LogoMagnus.vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  title: String,
  subtitle: String,
  back: { type: [Boolean, String], default: false }, // true = atrás; string = ruta
  brand: { type: Boolean, default: false }, // fila "Magnus ACADEMY" (solo en móvil; en escritorio está en el menú)
  corto: Boolean,
})

const volver = () => (typeof props.back === 'string' ? router.visit(props.back) : window.history.back())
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
      <slot name="extra" />
    </div>
  </header>
  <div v-if="$slots.default" class="flotante">
    <div class="contenedor"><slot /></div>
  </div>
</template>

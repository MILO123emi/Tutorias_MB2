<script setup>
import { router } from '@inertiajs/vue3'
import UserAvatar from '../../components/UserAvatar.vue'

const pad = (n) => String(n).padStart(2, '0')
const horaTexto = (h) => `${pad(h)}:00`

const fechaLarga = (iso) => {
  if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || ''
  const [y, m, d] = iso.split('-').map(Number)
  const fecha = new Date(y, m - 1, d)
  if (Number.isNaN(fecha.getTime())) return iso
  const t = new Intl.DateTimeFormat('es-HN', {
    weekday: 'long',
    day: 'numeric',
    month: 'short',
  })
    .format(fecha)
    .replace('.', '')
  return t.charAt(0).toUpperCase() + t.slice(1)
}

const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')

const hoy = new Date()
const fechaDefecto = `${hoy.getFullYear()}-${pad(hoy.getMonth() + 1)}-${pad(hoy.getDate())}`
const params = Object.fromEntries(new URLSearchParams(window.location.search))

const q = {
  tutor: params.tutor || 'Denis Zuniga',
  materia: params.materia || 'Cálculo I',
  fecha: params.fecha || fechaDefecto,
  hora: params.hora || 14,
  modalidad: params.modalidad || 'PRESENCIAL',
}
</script>

<template>
  <div class="contenedor pagina confirmacion">
    <div class="halo"><v-icon icon="mdi-check" size="40" color="#1240B5" /></div>
    <h1 class="titulo">¡Solicitud enviada!</h1>
    <p class="text-body-2 t-muted text-center mt-2 mb-0">
      Tu solicitud fue registrada. Te avisaremos cuando el tutor responda.
    </p>
    <img src="/img/magnus-feliz.webp" alt="" class="mascota" />

    <div class="tu-card pa-4 w-100">
      <div class="d-flex align-center" style="gap: 12px">
        <UserAvatar :size="56" :ring="0" style="background: var(--container); border: 0" />
        <div>
          <div class="text-body-1 font-weight-bold">{{ q.tutor }}</div>
          <div class="text-body-2 t-muted mt-1">{{ q.materia }}</div>
        </div>
      </div>
      <v-divider class="my-3" />
      <div class="text-body-2">{{ fechaLarga(q.fecha) }}</div>
      <div class="text-body-2 t-muted mt-1">
        {{ horaTexto(Number(q.hora)) }} – {{ horaTexto(Number(q.hora) + 1) }} · {{ modalidadTexto(q.modalidad) }}
      </div>
    </div>

    <v-btn class="btn-grad mt-6" block @click="router.visit('/estudiante/mis-tutorias')">
      Ver en mis tutorías
    </v-btn>
    <v-btn class="btn-contorno mt-3" block @click="router.visit('/estudiante/inicio')">
      Volver al inicio
    </v-btn>
  </div>
</template>

<style scoped>
.confirmacion {
  max-width: 460px !important;
  display: flex;
  flex-direction: column;
  align-items: center;
  padding-top: 40px;
}

.halo {
  width: 96px;
  height: 96px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: var(--accent-container);
  border: 2px solid rgba(255, 194, 31, .4);
  margin-bottom: 24px;
}

.titulo {
  font-size: 24px;
  font-weight: 800;
  margin: 0;
}

.mascota {
  width: 195px;
  height: 160px;
  object-fit: contain;
  margin: 16px 0;
}
</style>
<script setup>
import { reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import AppHeader from '../../components/AppHeader.vue'
import UserAvatar from '../../components/UserAvatar.vue'

defineProps({ id: String })
const q = Object.fromEntries(new URLSearchParams(window.location.search))

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, '0')
const horaTexto = (h) => `${pad(h)}:00`
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`
const fechaLarga = (iso) => {
  const [y, m, d] = iso.split('-').map(Number)
  const t = new Intl.DateTimeFormat('es-HN', { weekday: 'long', day: 'numeric', month: 'short' })
    .format(new Date(y, m - 1, d))
    .replace('.', '')
  return t.charAt(0).toUpperCase() + t.slice(1)
}
const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')
const modalidadYLugar = (m, lugar) => (lugar ? `${modalidadTexto(m)} · ${lugar}` : modalidadTexto(m))

const hoy = new Date()
const bloque = {
  tutor: q.tutor || 'Denis Zuniga',
  fecha: q.fecha || `${hoy.getFullYear()}-${pad(hoy.getMonth() + 1)}-${pad(hoy.getDate())}`,
  hora: Number(q.hora) || 14,
  modalidad: q.modalidad || 'PRESENCIAL',
  lugar: q.lugar ?? 'Biblioteca, 2.º piso',
}

const materias = [
  { id: 1, nombre: 'Cálculo I' },
  { id: 2, nombre: 'Álgebra' },
  { id: 3, nombre: 'Física I' },
]

const TEMA = { min: 5, max: 100 }
const DESC = { min: 20, max: 500 }
const form = reactive({ materia: null, tema: '', descripcion: '' })
const errores = reactive({ materia: '', tema: '', descripcion: '' })
const enviando = ref(false)

const validar = () => {
  const tema = form.tema.trim()
  const desc = form.descripcion.trim()
  errores.materia = form.materia ? '' : 'Elegí una materia de la lista.'
  errores.tema = !tema
    ? 'El tema es obligatorio.'
    : tema.length < TEMA.min
      ? `Escribí al menos ${TEMA.min} caracteres.`
      : tema.length > TEMA.max
        ? `Máximo ${TEMA.max} caracteres.`
        : ''
  errores.descripcion = !desc
    ? 'Contale al tutor qué necesitás repasar.'
    : desc.length < DESC.min
      ? `Escribí al menos ${DESC.min} caracteres (${desc.length}/${DESC.min}).`
      : desc.length > DESC.max
        ? `Máximo ${DESC.max} caracteres.`
        : ''
  return !errores.materia && !errores.tema && !errores.descripcion
}

const enviar = async () => {
  if (!validar() || enviando.value) return
  enviando.value = true
  await new Promise((r) => setTimeout(r, 700)) 

  router.visit('/estudiante/confirmacion', {
    replace: true,
    data: {
      tutor: bloque.tutor,
      materia: materias.find((m) => m.id === form.materia)?.nombre,
      fecha: bloque.fecha,
      hora: bloque.hora,
      modalidad: bloque.modalidad,
    },
  })
}
</script>

<template>
  <div>
    <AppHeader title="Solicitar tutoría" back corto />
    <div class="flotante">
      <div class="contenedor form-ancho">
        <div class="card-flotante pa-4">
          <div class="d-flex align-center" style="gap: 12px">
            <UserAvatar :size="48" />
            <div style="flex: 1; min-width: 0">
              <div class="text-body-2 font-weight-bold">{{ bloque.tutor }}</div>
              <div class="text-caption font-weight-bold t-primary mt-1">
                {{ fechaLarga(bloque.fecha) }} · {{ rangoHoras(bloque.hora, bloque.hora + 1) }}
              </div>
              <div class="text-caption t-muted mt-1">{{ modalidadYLugar(bloque.modalidad, bloque.lugar) }}</div>
            </div>
            <span class="pill" style="background: #fff; border: 1px solid var(--line); color: var(--primary)">Fijo</span>
          </div>
          <div class="text-caption t-muted mt-2">
            La modalidad y el lugar vienen del bloque y no se pueden cambiar.
          </div>
        </div>
      </div>
    </div>

    <div class="contenedor pagina form-ancho">
      <label class="d-block text-body-2 font-weight-bold mt-6 mb-2">Materia</label>
      <v-select
        variant="outlined"
        density="comfortable"
        rounded="lg"
        hide-details="auto"
        bg-color="white"
        color="#1240B5"
        v-model="form.materia"
        :items="materias"
        item-title="nombre"
        item-value="id"
        placeholder="Seleccioná la materia"
        :error-messages="errores.materia"
        @update:model-value="errores.materia = ''"
      />

      <label class="d-block text-body-2 font-weight-bold mt-4 mb-2">Tema</label>
      <v-text-field
        variant="outlined"
        density="comfortable"
        rounded="lg"
        hide-details="auto"
        bg-color="white"
        color="#1240B5"
        v-model="form.tema"
        placeholder="Derivadas implícitas"
        :counter="TEMA.max"
        :error-messages="errores.tema"
        @update:model-value="errores.tema = ''"
      />

      <label class="d-block text-body-2 font-weight-bold mt-4 mb-2">Descripción</label>
      <v-textarea
        variant="outlined"
        density="comfortable"
        rounded="lg"
        hide-details="auto"
        bg-color="white"
        color="#1240B5"
        v-model="form.descripcion"
        placeholder="Contale al tutor qué necesitás repasar"
        rows="4"
        auto-grow
        :counter="DESC.max"
        :error-messages="errores.descripcion"
        @update:model-value="errores.descripcion = ''"
      />

      <v-btn class="btn-grad mt-7" block :loading="enviando" @click="enviar">Confirmar solicitud</v-btn>
    </div>
  </div>
</template>

<style scoped>
.form-ancho {
  max-width: 640px !important;
}
</style>
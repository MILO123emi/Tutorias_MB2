<script setup>
import { computed, ref } from 'vue'
import AppHeader from '../../components/AppHeader.vue'

// ── Datos de ejemplo: reemplazar por la API ──
// Materias de MI carrera: GET /api/v1/materias (la API solo acepta materias de la carrera del estudiante).
const MI_CARRERA = 'Ing. en Sistemas'
const materiasCarrera = [
  { id: 1, nombre: 'Cálculo I' }, { id: 2, nombre: 'Álgebra' }, { id: 3, nombre: 'Física I' },
  { id: 4, nombre: 'Programación' }, { id: 5, nombre: 'Bases de datos' }, { id: 7, nombre: 'Estructuras de datos' },
]
// Mi postulación actual: GET /api/v1/postulaciones/mia -> data: null | { estado, motivo_rechazo, materias, ... }
const postulacion = ref(null)

const LIMITES = { bio: 1000, lugar: 255, materias: 10 }

const bio = ref('')
const lugar = ref('')
const enlace = ref('')
const seleccionadas = ref([])
const errores = ref({})
const enviando = ref(false)

const snack = ref({ abierto: false, texto: '', error: false })

// Mismo reglamento que SolicitarPostulacionRequest.
const urlValida = (v) => { try { const u = new URL(v); return ['http:', 'https:'].includes(u.protocol) } catch { return false } }

const validar = () => {
  const e = {}
  if (!seleccionadas.value.length) e.materias = 'Elegí al menos una materia.'
  else if (seleccionadas.value.length > LIMITES.materias) e.materias = `Podés elegir hasta ${LIMITES.materias} materias.`
  if (enlace.value.trim() && !urlValida(enlace.value.trim())) e.enlace = 'Escribí un enlace válido (https://…).'
  errores.value = e
  return !Object.keys(e).length
}

const alternar = (m) => {
  const i = seleccionadas.value.indexOf(m.id)
  if (i >= 0) seleccionadas.value.splice(i, 1)
  else seleccionadas.value.push(m.id)
  delete errores.value.materias
}

// Reemplazar por POST /api/v1/postulaciones { bio, lugar_presencial_default, enlace_virtual_default, materias: [ids] }
// 201 -> PerfilTutorResource (estado PENDIENTE). 409: ya hay postulación pendiente / ya sos tutor / perfil inactivo.
const enviar = async () => {
  if (!validar()) return
  enviando.value = true
  try {
    postulacion.value = {
      estado: 'PENDIENTE',
      motivo_rechazo: null,
      bio: bio.value.trim() || null,
      materias: materiasCarrera.filter((m) => seleccionadas.value.includes(m.id)),
    }
    snack.value = { abierto: true, texto: 'Postulación enviada. Bienestar la revisará.', error: false }
  } finally {
    enviando.value = false
  }
}

const ESTADOS = {
  PENDIENTE: { icono: 'mdi-timer-sand', pill: 'pill-amarillo', titulo: 'Postulación en revisión', texto: 'Bienestar está revisando tu postulación. Te avisaremos cuando haya respuesta.' },
  APROBADO: { icono: 'mdi-check-decagram', pill: 'pill-verde', titulo: '¡Ya sos tutor!', texto: 'Tu postulación fue aprobada. Publicá tus horarios para que los estudiantes puedan reservar.' },
  INACTIVO: { icono: 'mdi-account-off-outline', pill: 'pill-gris', titulo: 'Perfil de tutor inactivo', texto: 'Tu perfil de tutor está inactivo. Comunicate con Bienestar.' },
  RECHAZADO: { icono: 'mdi-close-circle-outline', pill: 'pill-rojo', titulo: 'Postulación rechazada', texto: 'Podés corregirla y volver a postularte.' },
}
const NOMBRE_PILL = { PENDIENTE: 'Pendiente', APROBADO: 'Aprobada', INACTIVO: 'Inactivo', RECHAZADO: 'Rechazada' }

const estado = computed(() => postulacion.value?.estado)
const info = computed(() => ESTADOS[estado.value])
// Con PENDIENTE / APROBADO / INACTIVO la API responde 409: se oculta el formulario. Rechazada puede volver a postular.
const puedePostular = computed(() => !postulacion.value || estado.value === 'RECHAZADO')
</script>

<template>
  <div>
    <AppHeader title="Postularme como tutor" subtitle="Compartí lo que sabés con tu carrera." back="/estudiante/mis-tutorias" corto />

    <div class="contenedor pagina" style="max-width: 640px">
      <!-- Estado de la postulación -->
      <div v-if="postulacion" class="tu-card pa-4 mt-4">
        <div class="d-flex align-center" style="gap: 12px">
          <v-icon :icon="info.icono" size="32" color="#1240B5" />
          <div style="flex: 1; min-width: 0">
            <div class="text-body-1 font-weight-bold">{{ info.titulo }}</div>
            <div class="text-caption t-muted mt-1">{{ info.texto }}</div>
          </div>
          <span class="pill" :class="info.pill">{{ NOMBRE_PILL[estado] }}</span>
        </div>
        <div v-if="estado === 'RECHAZADO' && postulacion.motivo_rechazo" class="info-suave mt-3">
          Motivo: {{ postulacion.motivo_rechazo }}
        </div>
        <div v-if="postulacion.materias?.length" class="d-flex flex-wrap mt-3" style="gap: 8px">
          <span v-for="m in postulacion.materias" :key="m.id" class="chip-tu chip-materia">{{ m.nombre }}</span>
        </div>
      </div>

      <!-- Formulario -->
      <div v-if="puedePostular" class="mt-4">
        <div class="info-suave mb-4">
          Solo podés postularte en materias de tu carrera ({{ MI_CARRERA }}). Bienestar revisa cada postulación antes de aprobarla.
        </div>

        <h2 class="seccion mb-2">¿En qué materias podés ayudar?</h2>
        <div class="d-flex flex-wrap" style="gap: 8px">
          <button
            v-for="m in materiasCarrera"
            :key="m.id"
            type="button"
            class="chip-tu"
            :class="{ on: seleccionadas.includes(m.id) }"
            @click="alternar(m)"
          >
            <v-icon v-if="seleccionadas.includes(m.id)" icon="mdi-check" size="16" />{{ m.nombre }}
          </button>
        </div>
        <p class="resumen mt-2 mb-0" :style="errores.materias ? 'color: var(--rojo)' : ''">
          {{ errores.materias || `${seleccionadas.length} de ${LIMITES.materias} materias` }}
        </p>

        <h2 class="seccion mt-6 mb-2">Sobre vos</h2>
        <v-textarea
          v-model="bio"
          variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5"
          label="Presentación (opcional)" placeholder="Contá tu experiencia y cómo explicás."
          rows="3" auto-grow :counter="LIMITES.bio" :maxlength="LIMITES.bio"
        />
        <v-text-field
          v-model="lugar" class="mt-4"
          variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5"
          label="Lugar presencial habitual (opcional)" placeholder="Biblioteca, cafetería…"
          :maxlength="LIMITES.lugar" prepend-inner-icon="mdi-map-marker-outline"
        />
        <v-text-field
          v-model="enlace" class="mt-4"
          variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5"
          label="Enlace virtual habitual (opcional)" placeholder="https://meet.google.com/…"
          :maxlength="LIMITES.lugar" prepend-inner-icon="mdi-video-outline" inputmode="url"
          :error-messages="errores.enlace" @update:model-value="delete errores.enlace"
        />

        <v-btn class="btn-grad mt-6" block :loading="enviando" :disabled="enviando" @click="enviar">
          {{ estado === 'RECHAZADO' ? 'Volver a postularme' : 'Enviar postulación' }}
        </v-btn>
      </div>
    </div>

    <v-snackbar v-model="snack.abierto" timeout="2800" :color="snack.error ? '#DC2626' : '#1240B5'" rounded="lg">{{ snack.texto }}</v-snackbar>
  </div>
</template>

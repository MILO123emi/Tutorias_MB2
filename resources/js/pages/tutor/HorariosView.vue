<script setup>
import { computed, ref } from 'vue'
import AppHeader from '../../components/AppHeader.vue'
import PublicarHorarioDialog from '../../components/PublicarHorarioDialog.vue'

const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']
const DIAS_CORTOS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb']
const HORAS = Array.from({ length: 14 }, (_, i) => 7 + i) // 7:00 a 20:00 (inicio del bloque)
const horaTexto = (h) => `${String(h).padStart(2, '0')}:00`
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`
const modalidadTexto = (m) => (String(m).toUpperCase() === 'VIRTUAL' ? 'Virtual' : 'Presencial')

// ── Datos de ejemplo: horario semanal publicado por el tutor (reemplazar por la API) ──
const bloques = ref([
  { diaSemana: 1, horaInicio: 8, modalidad: 'PRESENCIAL', lugar: 'Biblioteca, 2.º piso' },
  { diaSemana: 1, horaInicio: 9, modalidad: 'PRESENCIAL', lugar: 'Biblioteca, 2.º piso' },
  { diaSemana: 1, horaInicio: 14, modalidad: 'VIRTUAL', lugar: 'https://meet.example/tutor' },
  { diaSemana: 3, horaInicio: 10, modalidad: 'PRESENCIAL', lugar: '' },
  { diaSemana: 5, horaInicio: 15, modalidad: 'PRESENCIAL', lugar: 'Edificio B, aula 204' },
])
const dia = ref(1) // 1 = lunes … 6 = sábado

const delDia = computed(() => bloques.value.filter((b) => b.diaSemana === dia.value))
const publicadoEn = (hora) => delDia.value.find((b) => b.horaInicio === hora)
const cuenta = (d) => bloques.value.filter((b) => b.diaSemana === d).length
const resumen = computed(() => {
  const n = delDia.value.length
  const texto = n === 0 ? 'sin horarios publicados' : `${n} ${n === 1 ? 'horario publicado' : 'horarios publicados'}`
  return `${DIAS[dia.value - 1]} · ${texto}`
})

// Hora libre → diálogo para publicar. Hora publicada → confirmar que se quita.
const publicar = ref({ abierto: false, hora: 7 })
const quitar = ref({ abierto: false, bloque: null })
const snack = ref({ abierto: false, texto: '' })
const avisar = (texto) => (snack.value = { abierto: true, texto })

const alTocar = (hora) => {
  const b = publicadoEn(hora)
  if (b) quitar.value = { abierto: true, bloque: b }
  else publicar.value = { abierto: true, hora }
}

const confirmarPublicar = ({ modalidad, lugar }) => {
  bloques.value = bloques.value.filter(
    (b) => !(b.diaSemana === dia.value && b.horaInicio === publicar.value.hora),
  )
  bloques.value.push({ diaSemana: dia.value, horaInicio: publicar.value.hora, modalidad, lugar })
  avisar('Horario publicado.')
}

const confirmarQuitar = () => {
  const b = quitar.value.bloque
  if (!b) return
  bloques.value = bloques.value.filter((x) => x !== b)
  quitar.value.abierto = false
  avisar('Horario quitado.')
}
</script>

<template>
  <div>
    <AppHeader title="Mis horarios" subtitle="Tocá una hora libre para publicarla, o una publicada para quitarla." brand>
      <div class="dias">
        <button v-for="(corto, i) in DIAS_CORTOS" :key="corto" class="dia" :class="{ on: dia === i + 1 }" @click="dia = i + 1">
          <span class="dia-nombre">{{ corto }}</span>
          <span class="dia-num">{{ cuenta(i + 1) }}</span>
        </button>
      </div>
    </AppHeader>

    <div class="contenedor pagina">
      <h2 class="text-body-1 font-weight-bold mt-5 mb-3">{{ resumen }}</h2>
      <div class="tu-card pa-3 pa-md-4">
        <div v-for="h in HORAS" :key="h" class="fila">
          <span class="hora">{{ horaTexto(h) }}</span>
          <button class="celda" :class="{ publicada: publicadoEn(h) }" @click="alTocar(h)">
            <template v-if="publicadoEn(h)">
              <v-icon :icon="publicadoEn(h).modalidad === 'VIRTUAL' ? 'mdi-video-outline' : 'mdi-map-marker-outline'" size="16" />
              <strong>{{ modalidadTexto(publicadoEn(h).modalidad) }}</strong>
              <span v-if="publicadoEn(h).lugar" class="lugar">{{ publicadoEn(h).lugar }}</span>
            </template>
            <template v-else>+ Libre</template>
          </button>
        </div>
      </div>
    </div>

    <PublicarHorarioDialog v-model="publicar.abierto" :dia="dia" :hora="publicar.hora" @publicar="confirmarPublicar" />

    <v-dialog v-model="quitar.abierto" max-width="420">
      <v-card rounded="xl" class="pa-5">
        <div class="text-h6 font-weight-bold">¿Quitar este horario?</div>
        <p v-if="quitar.bloque" class="text-body-2 mt-3 mb-0">
          {{ DIAS[quitar.bloque.diaSemana - 1] }}, {{ rangoHoras(quitar.bloque.horaInicio, quitar.bloque.horaInicio + 1).replace(' – ', ' a ') }}<br />
          {{ modalidadTexto(quitar.bloque.modalidad) }}<template v-if="quitar.bloque.lugar"> · {{ quitar.bloque.lugar }}</template>
        </p>
        <p class="text-body-2 t-muted mt-3">Los estudiantes ya no podrán reservar en este horario.</p>
        <div class="d-flex justify-end mt-2" style="gap: 8px">
          <v-btn variant="text" class="text-none font-weight-bold" rounded="lg" color="#5A6478" @click="quitar.abierto = false">Cancelar</v-btn>
          <v-btn class="btn-chico rojo" style="min-height: 44px !important" @click="confirmarQuitar">Quitar</v-btn>
        </div>
      </v-card>
    </v-dialog>

    <v-snackbar v-model="snack.abierto" timeout="2200" color="#1240B5" rounded="lg">{{ snack.texto }}</v-snackbar>
  </div>
</template>

<style scoped>
.dias {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 6px;
  max-width: 560px;
}
.dia {
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 20px;
  height: 64px;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  box-shadow: 0 6px 14px rgba(18, 64, 181, .10);
  cursor: pointer;
  font: inherit;
  transition: all .12s;
}
.dia-nombre {
  font-size: 11px;
  color: var(--grey);
}
.dia-num {
  font-size: 16px;
  font-weight: 800;
  color: var(--ink);
  margin-top: 2px;
}
.dia.on {
  background: var(--primary);
  border-color: var(--primary);
}
.dia.on .dia-nombre {
  color: var(--sobre-azul);
}
.dia.on .dia-num {
  color: #fff;
}
.fila {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 3px 0;
}
.hora {
  width: 52px;
  text-align: right;
  font-size: 11px;
  color: var(--grey);
  flex: none;
}
.celda {
  flex: 1;
  min-height: 44px;
  border-radius: 10px;
  border: 1px solid #E5E7EB;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font: inherit;
  font-size: 12px;
  font-weight: 700;
  color: var(--grey-light);
  cursor: pointer;
  padding: 0 12px;
  transition: all .12s;
}
.celda:hover {
  border-color: var(--primary);
  color: var(--primary);
}
.celda.publicada {
  background: var(--container);
  border-color: var(--soft);
  color: var(--primary);
  justify-content: flex-start;
}
.celda .lugar {
  font-weight: 500;
  color: var(--grey);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
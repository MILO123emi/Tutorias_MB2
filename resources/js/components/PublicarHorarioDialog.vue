<script setup>
import { computed, ref, watch } from 'vue'

// Publicar una hora libre (dialog_agregar_horario.xml): modalidad y lugar o enlace.
const props = defineProps({ modelValue: Boolean, dia: Number, hora: Number })
const emit = defineEmits(['update:modelValue', 'publicar'])

const DIAS = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado']
const rangoHoras = (a, b) => `${String(a).padStart(2, '0')}:00 – ${String(b).padStart(2, '0')}:00`

const modalidad = ref('PRESENCIAL')
const lugar = ref('')
watch(() => props.modelValue, (v) => { if (v) { modalidad.value = 'PRESENCIAL'; lugar.value = '' } })

const virtual = computed(() => modalidad.value === 'VIRTUAL')
const titulo = computed(() => `${DIAS[(props.dia ?? 1) - 1]}, ${rangoHoras(props.hora ?? 7, (props.hora ?? 7) + 1).replace(' – ', ' a ')}`)
const publicar = () => { emit('publicar', { modalidad: modalidad.value, lugar: lugar.value.trim() }); emit('update:modelValue', false) }
</script>

<template>
  <v-dialog :model-value="modelValue" max-width="440" @update:model-value="emit('update:modelValue', $event)">
    <v-card rounded="xl" class="pa-5">
      <div class="text-h6 font-weight-bold">{{ titulo }}</div>
      <div class="text-body-2 font-weight-bold mt-4 mb-2">Modalidad</div>
      <v-btn-toggle v-model="modalidad" mandatory divided color="#1240B5" class="w-100" variant="outlined">
        <v-btn value="PRESENCIAL" class="flex-1-1 text-none">Presencial</v-btn>
        <v-btn value="VIRTUAL" class="flex-1-1 text-none">Virtual</v-btn>
      </v-btn-toggle>
      <v-text-field variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5"
        v-model="lugar" class="mt-4" :label="virtual ? 'Enlace de la reunión (opcional)' : 'Aula o lugar (opcional)'"
        :hint="virtual ? 'Si lo dejás vacío se usa el enlace de tu perfil.' : 'Si lo dejás vacío se usa el lugar de tu perfil.'" persistent-hint
        :prepend-inner-icon="virtual ? 'mdi-video-outline' : 'mdi-map-marker-outline'"
      />
      <div class="d-flex justify-end mt-5" style="gap: 8px">
        <v-btn variant="text" class="text-none font-weight-bold" rounded="lg" color="#5A6478" @click="emit('update:modelValue', false)">Cancelar</v-btn>
        <v-btn class="btn-grad" style="min-height: 44px" @click="publicar">Publicar</v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>

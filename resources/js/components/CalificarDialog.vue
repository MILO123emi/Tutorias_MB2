<script setup>
import { ref, watch } from 'vue'

// Califica una tutoría completada: puntuación de 1 a 5 y comentario opcional (máx. 1000, como CalificarTutoriaRequest).
const props = defineProps({ modelValue: Boolean, tutor: String })
const emit = defineEmits(['update:modelValue', 'confirmar'])

const puntuacion = ref(0)
const comentario = ref('')
const error = ref('')
watch(() => props.modelValue, (v) => { if (v) { puntuacion.value = 0; comentario.value = ''; error.value = '' } })

const ETIQUETAS = ['', 'Mala', 'Regular', 'Buena', 'Muy buena', 'Excelente']

const enviar = () => {
  if (puntuacion.value < 1) { error.value = 'Elegí de 1 a 5 estrellas.'; return }
  emit('confirmar', { puntuacion: puntuacion.value, comentario: comentario.value.trim() || null })
  emit('update:modelValue', false)
}
</script>

<template>
  <v-dialog :model-value="modelValue" max-width="440" @update:model-value="emit('update:modelValue', $event)">
    <v-card rounded="xl" class="pa-5">
      <div class="text-h6 font-weight-bold">Calificar tutoría</div>
      <p class="text-body-2 t-muted mt-1 mb-4">¿Cómo te fue con {{ tutor }}? Tu opinión ayuda a otros estudiantes.</p>

      <div class="d-flex flex-column align-center mb-4">
        <v-rating v-model="puntuacion" length="5" size="40" color="#FFC21F" active-color="#FFC21F" hover @update:model-value="error = ''" />
        <div class="text-body-2 font-weight-bold mt-1" style="min-height: 22px">{{ ETIQUETAS[puntuacion] }}</div>
        <div v-if="error" class="text-caption mt-1" style="color: var(--rojo)">{{ error }}</div>
      </div>

      <v-textarea
        v-model="comentario"
        variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5"
        label="Comentario (opcional)" rows="3" auto-grow counter="1000" maxlength="1000"
      />
      <div class="d-flex justify-end mt-4" style="gap: 8px">
        <v-btn variant="text" class="text-none font-weight-bold" rounded="lg" color="#5A6478" @click="emit('update:modelValue', false)">Ahora no</v-btn>
        <v-btn class="btn-grad" style="min-height: 44px" @click="enviar">Enviar calificación</v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>

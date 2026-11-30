<script setup>
import { ref, watch } from 'vue'

// Pide un motivo antes de cancelar o reportar una inasistencia.
const props = defineProps({
  modelValue: Boolean, titulo: String, mensaje: String, confirmar: { type: String, default: 'Confirmar' }, minimo: { type: Number, default: 10 },
})
const emit = defineEmits(['update:modelValue', 'confirmar'])
const motivo = ref('')
const error = ref('')
watch(() => props.modelValue, (v) => { if (v) { motivo.value = ''; error.value = '' } })

const enviar = () => {
  if (motivo.value.trim().length < props.minimo) { error.value = `Escribí al menos ${props.minimo} caracteres.`; return }
  emit('confirmar', motivo.value.trim())
  emit('update:modelValue', false)
}
</script>

<template>
  <v-dialog :model-value="modelValue" max-width="440" @update:model-value="emit('update:modelValue', $event)">
    <v-card rounded="xl" class="pa-5">
      <div class="text-h6 font-weight-bold">{{ titulo }}</div>
      <p class="text-body-2 t-muted mt-1 mb-4">{{ mensaje }}</p>
      <v-textarea variant="outlined" density="comfortable" rounded="lg" hide-details="auto" bg-color="white" color="#1240B5" v-model="motivo" label="Motivo" rows="3" auto-grow counter="300" maxlength="300" :error-messages="error" @update:model-value="error = ''" />
      <div class="d-flex justify-end mt-4" style="gap: 8px">
        <v-btn variant="text" class="text-none font-weight-bold" rounded="lg" color="#5A6478" @click="emit('update:modelValue', false)">Volver</v-btn>
        <v-btn class="btn-grad" style="min-height: 44px" @click="enviar">{{ confirmar }}</v-btn>
      </div>
    </v-card>
  </v-dialog>
</template>

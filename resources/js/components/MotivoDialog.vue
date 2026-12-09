<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { ref, watch } from "vue";

// Pide un motivo antes de cancelar o reportar una inasistencia.
const props = defineProps({
  modelValue: Boolean,
  titulo: String,
  mensaje: String,
  confirmar: { type: String, default: "Confirmar" },
  minimo: { type: Number, default: 10 },
});
const emit = defineEmits(["update:modelValue", "confirmar"]);
const motivo = ref("");
const error = ref("");
watch(
  () => props.modelValue,
  (v) => {
    if (v) {
      motivo.value = "";
      error.value = "";
    }
  },
);

const enviar = () => {
  if (motivo.value.trim().length < props.minimo) {
    error.value = `Escriba al menos ${props.minimo} caracteres.`;
    return;
  }
  emit("confirmar", motivo.value.trim());
  emit("update:modelValue", false);
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";

import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
</script>
<template>
  <DialogoMarca
    :model-value="modelValue"
    :titulo="titulo"
    :descripcion="mensaje"
    @update:model-value="emit('update:modelValue', $event)"
    ><NotaFormulario />
    <CampoMarca required
      v-model="motivo"
      textarea
      label="Motivo"
      rows="4"
      maxlength="300"
      :error-messages="error"
      @update:model-value="error = ''"
    />
    <div class="acciones-dialogo">
      <BotonMarca variante="contorno" @click="emit('update:modelValue', false)">Volver</BotonMarca
      ><BotonMarca @click="enviar">{{ confirmar }}</BotonMarca>
    </div></DialogoMarca
  >
</template>

<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { ref, watch } from "vue";

// Califica una tutoría completada: puntuación de 1 a 5 y comentario opcional (máx. 1000, como CalificarTutoriaRequest).
const props = defineProps({ modelValue: Boolean, tutor: String, modoConfirmacion: Boolean });
const emit = defineEmits(["update:modelValue", "confirmar"]);

const puntuacion = ref(0);
const comentario = ref("");
const error = ref("");
watch(
  () => props.modelValue,
  (v) => {
    if (v) {
      puntuacion.value = 0;
      comentario.value = "";
      error.value = "";
    }
  },
);

const ETIQUETAS = ["", "Mala", "Regular", "Buena", "Muy buena", "Excelente"];

const enviar = () => {
  if (puntuacion.value < 1) {
    error.value = "Elija de 1 a 5 estrellas.";
    return;
  }
  emit("confirmar", { puntuacion: puntuacion.value, comentario: comentario.value.trim() || null });
  emit("update:modelValue", false);
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";

import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
import { Star } from "@lucide/vue";
</script>
<template>
  <DialogoMarca
    :model-value="modelValue"
    :titulo="modoConfirmacion ? 'Confirmar asistencia' : 'Calificar tutoría'"
    :descripcion="modoConfirmacion ? '¿Se dio la tutoría? Califique a su tutor para confirmarla.' : `¿Cómo le fue con ${tutor}? Su opinión ayuda a otros estudiantes.`"
    @update:model-value="emit('update:modelValue', $event)"
    ><NotaFormulario />
    <fieldset class="text-center">
      <legend class="text-sm font-semibold">Puntuación de la tutoría<span class="ml-1 text-red-600" aria-hidden="true">*</span></legend>
      <div class="flex justify-center gap-1">
        <label v-for="n in 5" :key="n" class="estrella"
          ><input
            v-model="puntuacion"
            type="radio" required aria-required="true"
            name="puntuacion"
            :value="n"
            :aria-label="`${n} ${n === 1 ? 'estrella' : 'estrellas'}`"
            @change="error = ''" /><Star
            :size="36"
            :class="n <= puntuacion ? 'fill-current text-amber-500' : 'text-muted-foreground'"
            aria-hidden="true"
        /></label>
      </div>
      <p class="mt-3 min-h-6 font-bold">{{ ETIQUETAS[puntuacion] }}</p>
      <p v-if="error" class="campo-error" role="alert">{{ error }}</p>
    </fieldset>
    <CampoMarca
      v-model="comentario"
      textarea
      label="Comentario (opcional)"
      rows="3"
      maxlength="1000"
      hint="Solo lo lee Bienestar Estudiantil. Su tutor no lo ve. Sirve para mejorar las tutorías."
    />
    <div class="acciones-dialogo">
      <BotonMarca variante="contorno" @click="emit('update:modelValue', false)">Ahora no</BotonMarca
      ><BotonMarca :disabled="puntuacion < 1" @click="enviar">{{ modoConfirmacion ? 'Confirmar asistencia' : 'Enviar calificación' }}</BotonMarca>
    </div></DialogoMarca
  >
</template>

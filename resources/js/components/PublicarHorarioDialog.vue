<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, ref, watch } from "vue";

// Publicar una hora libre (dialog_agregar_horario.xml): modalidad y lugar o enlace.
const props = defineProps({ modelValue: Boolean, dia: Number, hora: Number });
const emit = defineEmits(["update:modelValue", "publicar"]);

const DIAS = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
const rangoHoras = (a, b) => `${String(a).padStart(2, "0")}:00 – ${String(b).padStart(2, "0")}:00`;

const modalidad = ref("PRESENCIAL");
const lugar = ref("");
watch(
  () => props.modelValue,
  (v) => {
    if (v) {
      modalidad.value = "PRESENCIAL";
      lugar.value = "";
    }
  },
);

const virtual = computed(() => modalidad.value === "VIRTUAL");
const titulo = computed(
  () =>
    `${DIAS[(props.dia ?? 1) - 1]}, ${rangoHoras(props.hora ?? 7, (props.hora ?? 7) + 1).replace(" – ", " a ")}`,
);
const publicar = () => {
  emit("publicar", { modalidad: modalidad.value, lugar: lugar.value.trim() });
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
    descripcion="Publique este bloque para que puedan solicitarle una tutoría."
    @update:model-value="emit('update:modelValue', $event)"
    ><NotaFormulario />
    <fieldset aria-required="true">
      <legend class="mb-3 text-sm font-bold">Modalidad<span class="ml-1 text-red-600" aria-hidden="true">*</span></legend>
      <div class="tab-bar" style="--tabs: 2">
        <span
          class="tab-indicator"
          :style="{ transform: `translateX(${modalidad === 'VIRTUAL' ? 100 : 0}%)` }"
          aria-hidden="true"
        /><button
          type="button"
          :aria-pressed="modalidad === 'PRESENCIAL'"
          @click="modalidad = 'PRESENCIAL'"
        >
          Presencial</button
        ><button
          type="button"
          :aria-pressed="modalidad === 'VIRTUAL'"
          @click="modalidad = 'VIRTUAL'"
        >
          Virtual
        </button>
      </div>
    </fieldset>
    <CampoMarca
      v-model="lugar"
      :label="virtual ? 'Enlace de la reunión (opcional)' : 'Aula o lugar (opcional)'"
      :hint="
        virtual
          ? 'Si lo deja vacío, se usa el enlace de su perfil.'
          : 'Si lo deja vacío, se usa el lugar de su perfil.'
      "
    />
    <div class="acciones-dialogo">
      <BotonMarca variante="contorno" @click="emit('update:modelValue', false)">Cancelar</BotonMarca
      ><BotonMarca @click="publicar">Publicar</BotonMarca>
    </div></DialogoMarca
  >
</template>

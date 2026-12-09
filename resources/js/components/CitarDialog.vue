<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { watch } from "vue";
import { useForm } from "@inertiajs/vue3";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";

// Crea una citación (POST /admin/citaciones) para la persona indicada.
const props = defineProps({
  modelValue: Boolean,
  citado: Object, // { id, name }
  tutoriaId: Number,
  bitacoraId: Number,
});
const emit = defineEmits(["update:modelValue"]);

const form = useForm({
  user_id: null,
  mensaje: "",
  fecha_cita: "",
  tutoria_id: null,
  bitacora_id: null,
});

watch(
  () => props.modelValue,
  (abierto) => {
    if (!abierto) return;
    form.reset();
    form.clearErrors();
    form.user_id = props.citado?.id ?? null;
    form.tutoria_id = props.tutoriaId ?? null;
    form.bitacora_id = props.bitacoraId ?? null;
  },
);

const hoy = new Date().toLocaleDateString("en-CA");

const enviar = () =>
  form
    .transform((datos) => ({
      ...datos,
      // Solo la fecha (Y-m-d); vacío se manda como null.
      fecha_cita: datos.fecha_cita || null,
    }))
    .post("/admin/citaciones", {
      preserveScroll: true,
      onSuccess: () => emit("update:modelValue", false),
    });
</script>

<template>
  <DialogoMarca
    :model-value="modelValue"
    :titulo="`Citar a ${citado?.name ?? ''}`"
    descripcion="La persona recibirá la citación en la app, en la web (Avisos) y por correo."
    @update:model-value="emit('update:modelValue', $event)"
  >
    <form class="grid gap-4" @submit.prevent="enviar">
      <NotaFormulario />
      <CampoMarca required
        v-model="form.mensaje"
        textarea
        label="Mensaje"
        rows="4"
        maxlength="1000"
        hint="Mínimo 10 caracteres."
        :error-messages="form.errors.mensaje || form.errors.user_id || form.errors.tutoria_id"
      />
      <CampoMarca
        v-model="form.fecha_cita"
        type="date"
        :min="hoy"
        label="Fecha de la cita (opcional)"
        :error-messages="form.errors.fecha_cita"
      />
      <div class="acciones-dialogo">
        <BotonMarca variante="contorno" @click="emit('update:modelValue', false)"
          >Volver</BotonMarca
        >
        <BotonMarca type="submit">{{ form.processing ? "Enviando…" : "Enviar citación" }}</BotonMarca>
      </div>
    </form>
  </DialogoMarca>
</template>

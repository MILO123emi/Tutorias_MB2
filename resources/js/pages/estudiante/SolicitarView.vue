<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { fechaLarga } from "@/lib/fechas";
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import UserAvatar from "../../components/UserAvatar.vue";

const props = defineProps({ tutor: Object, bloque: Object, materias: Object });

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, "0");
const horaTexto = (h) => `${pad(h)}:00`;
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`;

const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");
const modalidadYLugar = (m, lugar) =>
  lugar ? `${modalidadTexto(m)} · ${lugar}` : modalidadTexto(m);

const tutor = props.tutor?.data ?? props.tutor;
const bloque = {
  tutor: tutor?.name,
  fecha: props.bloque.fecha,
  hora: props.bloque.hora_inicio,
  modalidad: props.bloque.modalidad,
  lugar: props.bloque.lugar_o_enlace,
};
const materias = props.materias?.data ?? [];

const TEMA = { min: 1, max: 255 };
const DESC = { min: 0, max: 5000 };
const form = reactive({ materia: null, tema: "", descripcion: "" });
const errores = reactive({ materia: "", tema: "", descripcion: "" });
const enviando = ref(false);

const validar = () => {
  const tema = form.tema.trim();
  const desc = form.descripcion.trim();
  errores.materia = form.materia ? "" : "Elija una materia de la lista.";
  errores.tema = !tema
    ? "El tema es obligatorio."
    : tema.length < TEMA.min
      ? `Escriba al menos ${TEMA.min} caracteres.`
      : tema.length > TEMA.max
        ? `Máximo ${TEMA.max} caracteres.`
        : "";
  errores.descripcion =
    desc.length < DESC.min
      ? `Escriba al menos ${DESC.min} caracteres (${desc.length}/${DESC.min}).`
      : desc.length > DESC.max
        ? `Máximo ${DESC.max} caracteres.`
        : "";
  return !errores.materia && !errores.tema && !errores.descripcion;
};

const enviar = async () => {
  if (!validar() || enviando.value) return;
  enviando.value = true;
  router.post(
    "/estudiante/tutorias",
    {
      tutor_id: tutor.id,
      fecha: bloque.fecha,
      hora_inicio: bloque.hora,
      materia_id: form.materia,
      tema: form.tema.trim(),
      descripcion: form.descripcion.trim() || null,
    },
    {
      onError: (errors) => {
        enviando.value = false;
        errores.descripcion = errors.general || errors.descripcion || "";
        errores.tema = errors.tema || "";
        errores.materia = errors.materia_id || "";
      },
      onFinish: () => {
        enviando.value = false;
      },
    },
  );
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
</script>

<template>
  <div>
    <BandaMarca title="Solicitar tutoría" subtitle="Cuéntenos qué necesita repasar." back corto />
    <div class="contenedor contenido-flotante solicitud-grid">
      <form class="tarjeta space-y-6 p-6" data-enter @submit.prevent="enviar">
      <NotaFormulario />
        <p class="marca-ceja text-primary">01 · Prepare su tutoría</p>
        <SelectMarca required
          v-model="form.materia"
          label="Materia"
          :items="materias"
          item-title="nombre"
          item-value="id"
          placeholder="Seleccione la materia"
          :error-messages="errores.materia"
          @update:model-value="errores.materia = ''"
        /><CampoMarca required
          v-model="form.tema"
          label="Tema"
          placeholder="Derivadas implícitas"
          :error-messages="errores.tema"
          @update:model-value="errores.tema = ''"
        /><CampoMarca
          v-model="form.descripcion"
          textarea
          label="Descripción"
          placeholder="Cuéntele al tutor qué necesita repasar"
          rows="5"
          :error-messages="errores.descripcion"
          @update:model-value="errores.descripcion = ''"
        /><BotonMarca type="submit" class="w-full" :cargando="enviando">{{
          enviando ? "Enviando solicitud…" : "Confirmar solicitud"
        }}</BotonMarca>
      </form>
      <aside class="tarjeta self-start p-6 lg:sticky lg:top-6">
        <p class="marca-ceja text-primary">02 · Su horario elegido</p>
        <div class="mt-5 flex items-center gap-4">
          <UserAvatar :size="64" :src="tutor.foto_url" :nombre="tutor.name" />
          <h2 class="text-lg font-extrabold">{{ bloque.tutor }}</h2>
        </div>
        <hr class="my-6" />
        <p class="font-bold">{{ fechaLarga(bloque.fecha) }}</p>
        <p class="mt-2 text-primary">{{ rangoHoras(bloque.hora, bloque.hora + 1) }}</p>
        <p class="mt-4 text-sm text-muted-foreground">
          {{ modalidadYLugar(bloque.modalidad, bloque.lugar) }}
        </p>
        <p class="info-suave mt-6">
          La modalidad y el lugar corresponden al horario publicado por el tutor.
        </p>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { fechaLarga } from "@/lib/fechas";
import { router } from "@inertiajs/vue3";
import UserAvatar from "../../components/UserAvatar.vue";

const pad = (n) => String(n).padStart(2, "0");
const horaTexto = (h) => `${pad(h)}:00`;


const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");

const props = defineProps({ tutoria: Object });
const data = props.tutoria?.data ?? props.tutoria;
const q = {
  tutor: data?.tutor?.name,
  materia: data?.materia?.nombre,
  fecha: data?.fecha,
  hora: data?.hora_inicio,
  modalidad: data?.modalidad,
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";

import BandaMarca from "@/components/magnus/BandaMarca.vue";
import Mascota from "@/components/magnus/Mascota.vue";
</script>

<template>
  <div>
    <BandaMarca title="¡Solicitud enviada!" subtitle="Te avisaremos cuando el tutor responda." />
    <div class="contenedor contenido-flotante mx-auto max-w-xl pb-12">
      <div class="tarjeta p-6 text-center">
        <Mascota tipo="pulgar" />
        <div class="mt-4 flex items-center gap-4 text-left">
          <UserAvatar :size="56" :src="data?.tutor?.foto_url" :nombre="q.tutor" />
          <div>
            <h2 class="text-lg font-extrabold">{{ q.tutor }}</h2>
            <p class="text-sm text-muted-foreground">{{ q.materia }}</p>
          </div>
        </div>
        <hr class="my-5" />
        <p class="font-bold">{{ fechaLarga(q.fecha) }}</p>
        <p class="mt-2 text-sm text-muted-foreground">
          {{ horaTexto(Number(q.hora)) }} – {{ horaTexto(Number(q.hora) + 1) }} ·
          {{ modalidadTexto(q.modalidad) }}
        </p>
        <BotonMarca class="mt-6 w-full" @click="router.visit('/estudiante/mis-tutorias')"
          >Ver en mis tutorías</BotonMarca
        ><BotonMarca
          variante="contorno"
          class="mt-3 w-full"
          @click="router.visit('/estudiante/explorar')"
          >Volver al inicio</BotonMarca
        >
      </div>
    </div>
  </div>
</template>

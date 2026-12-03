<script setup>
import { computed } from "vue";
import UserAvatar from "./UserAvatar.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({ tutor: { type: Object, required: true } });
const esNuevo = computed(() => props.tutor.totalCalificaciones < 3);
const materias = computed(() => props.tutor.materias.map((m) => m.nombre).join(" · "));
import { ChevronRight, Star } from "@lucide/vue";

import SpotlightCard from "@/components/bits/SpotlightCard.vue";
</script>

<template>
  <SpotlightCard class="tutor-explorar h-full"
    ><a
      :href="`/estudiante/tutores/${tutor.id}`"
      class="flex h-full flex-col p-6"
      @click.prevent="router.visit(`/estudiante/tutores/${tutor.id}`)"
      ><div class="flex items-start justify-between gap-3">
        <UserAvatar :size="72" :src="tutor.foto_url" :nombre="tutor.name" /><span
          v-if="esNuevo"
          class="pill pill-sol"
          data-bounce
          >Nuevo tutor</span
        ><span v-else class="pill pill-azul" data-bounce
          ><Star :size="14" class="mr-1 fill-current" />{{
            Number(tutor.promedio ?? tutor.promedio_calificacion).toFixed(1)
          }}
          ({{ tutor.totalCalificaciones ?? tutor.total_calificaciones }})</span
        >
      </div>
      <h2 class="mt-5 text-lg font-extrabold whitespace-normal">{{ tutor.name }}</h2>
      <p class="mt-1 text-xs text-muted-foreground">
        {{ typeof tutor.carrera === "string" ? tutor.carrera : tutor.carrera?.nombre }}
      </p>
      <p class="mt-4 flex-1 text-sm text-primary">{{ materias }}</p>
      <span class="mt-6 flex items-center justify-between border-t pt-4 text-sm font-bold"
        >Ver perfil y horarios<ChevronRight :size="20" /></span></a
  ></SpotlightCard>
</template>

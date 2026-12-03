<script setup lang="ts">
import { router, usePage } from "@inertiajs/vue3";
import { onBeforeUnmount, onMounted, ref } from "vue";
const page = usePage();
const cargando = ref(false);
const visits = new Set<string>();
const cleanup: (() => void)[] = [];
onMounted(() => {
  cleanup.push(
    router.on("start", ({ detail: { visit } }) => {
      if (visit.method !== "get" || visit.url.pathname !== page.url.split("?")[0]) return;
      visits.add(visit.id);
      cargando.value = visits.size > 0;
    }),
  );
  cleanup.push(
    router.on("finish", ({ detail: { visit } }) => {
      visits.delete(visit.id);
      cargando.value = visits.size > 0;
    }),
  );
});
onBeforeUnmount(() => {
  cleanup.forEach((remove) => remove());
  visits.clear();
});
</script>
<template>
  <div class="resultados-carga" :aria-busy="cargando">
    <div v-if="cargando" class="esqueletos-lista" role="status">
      <span class="sr-only">Actualizando resultados…</span>
      <div v-for="i in 3" :key="i" class="tarjeta esqueleto-tarjeta" aria-hidden="true">
        <span class="esqueleto esqueleto-avatar" /><span class="esqueleto" /><span
          class="esqueleto"
        /><span class="esqueleto esqueleto-corta" />
      </div>
    </div>
    <div
      :class="{ 'resultados-pendientes': cargando }"
      :inert="cargando || undefined"
      :aria-hidden="cargando || undefined"
    >
      <slot />
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { BookOpen, X } from "@lucide/vue";
import {
  ComboboxAnchor,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxPortal,
  ComboboxRoot,
  ComboboxViewport,
} from "reka-ui";

// Buscador de materias: escribir filtra la lista en vez de recorrer cientos de opciones.
const props = defineProps({
  modelValue: { type: Object, default: null },
  materias: { type: Array, default: () => [] },
});
const emit = defineEmits(["update:modelValue"]);
const MAXIMO = 30;
const texto = ref("");
const normalizar = (valor) =>
  String(valor ?? "")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .toLowerCase();
const resultados = computed(() => {
  const buscado = normalizar(texto.value.trim());
  const lista = buscado
    ? props.materias.filter((m) => normalizar(`${m.nombre} ${m.carrera ?? ""}`).includes(buscado))
    : props.materias;
  return lista.slice(0, MAXIMO);
});
const elegir = (materia) => {
  texto.value = "";
  emit("update:modelValue", materia ?? null);
};
</script>

<template>
  <ComboboxRoot
    :model-value="modelValue"
    by="id"
    ignore-filter
    open-on-focus
    reset-search-term-on-blur
    class="buscador-materia"
    @update:model-value="elegir"
  >
    <ComboboxAnchor class="tarjeta flex min-h-12 items-center gap-3 px-4">
      <BookOpen :size="20" class="shrink-0 text-primary" aria-hidden="true" />
      <ComboboxInput
        v-model="texto"
        class="min-h-11 min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none"
        :display-value="(m) => m?.nombre ?? ''"
        placeholder="Buscar materia…"
        aria-label="Buscar materia"
      />
      <button
        v-if="modelValue"
        type="button"
        class="flex size-8 shrink-0 items-center justify-center rounded-full text-muted-foreground hover:bg-muted hover:text-foreground"
        aria-label="Quitar filtro de materia"
        @click="elegir(null)"
      >
        <X :size="16" aria-hidden="true" />
      </button>
    </ComboboxAnchor>
    <ComboboxPortal>
      <ComboboxContent
        position="popper"
        :side-offset="6"
        class="z-50 max-h-72 w-[var(--reka-combobox-trigger-width)] overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg"
      >
        <ComboboxViewport class="max-h-72 overflow-y-auto p-1">
          <ComboboxEmpty class="px-3 py-2 text-sm text-muted-foreground">
            No hay materias con ese nombre.
          </ComboboxEmpty>
          <ComboboxItem
            v-for="materia in resultados"
            :key="materia.id"
            :value="materia"
            class="cursor-pointer rounded-lg px-3 py-2 text-sm outline-none data-[highlighted]:bg-accent data-[state=checked]:font-bold"
          >
            <span class="block">{{ materia.nombre }}</span>
            <span v-if="materia.carrera" class="block text-xs font-normal text-muted-foreground">{{
              materia.carrera
            }}</span>
          </ComboboxItem>
          <p
            v-if="resultados.length === MAXIMO"
            class="px-3 py-2 text-xs text-muted-foreground"
          >
            Escriba más letras para ver otras materias.
          </p>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>

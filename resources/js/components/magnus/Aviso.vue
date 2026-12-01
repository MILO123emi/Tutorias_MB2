<script setup lang="ts">
import { watch, onBeforeUnmount } from "vue";
import { X } from "@lucide/vue";
const props = withDefaults(
  defineProps<{ modelValue: boolean; timeout?: number | string; error?: boolean }>(),
  { timeout: 2800 },
);
const emit = defineEmits(["update:modelValue"]);
let timer: ReturnType<typeof setTimeout> | undefined;
watch(
  () => props.modelValue,
  (open) => {
    clearTimeout(timer);
    if (open) timer = setTimeout(() => emit("update:modelValue", false), Number(props.timeout));
  },
  { immediate: true },
);
onBeforeUnmount(() => clearTimeout(timer));
</script>
<template>
  <Transition name="pagina"
    ><div
      v-if="modelValue"
      role="status"
      class="aviso-magnus"
      :class="{ 'text-destructive': error }"
    >
      <span><slot /></span
      ><button
        class="boton-icono"
        aria-label="Cerrar aviso"
        @click="emit('update:modelValue', false)"
      >
        <X :size="18" />
      </button></div
  ></Transition>
</template>

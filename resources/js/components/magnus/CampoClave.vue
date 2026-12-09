<script setup lang="ts">
import { ref, useId } from "vue";
import { Eye, EyeOff } from "@lucide/vue";
import EtiquetaCampo from "./EtiquetaCampo.vue";

// Campo de contraseña con botón para mostrarla u ocultarla.
defineOptions({ inheritAttrs: false });
withDefaults(
  defineProps<{ modelValue?: string; label: string; errorMessages?: string | string[]; hint?: string }>(),
  { modelValue: "" },
);
const emit = defineEmits<{ "update:modelValue": [value: string] }>();
const id = useId();
const visible = ref(false);
</script>

<template>
  <div class="campo" :class="$attrs.class">
    <EtiquetaCampo :for="id" :required="$attrs.required !== undefined && $attrs.required !== false">{{ label }}</EtiquetaCampo>
    <div class="relative">
      <input
        :id="id"
        :value="modelValue"
        v-bind="{ ...$attrs, class: undefined }"
        :type="visible ? 'text' : 'password'"
        class="campo-control pr-12"
        :aria-required="$attrs.required !== undefined && $attrs.required !== false ? true : undefined"
        :aria-invalid="!!errorMessages"
        :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
        @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
      />
      <button
        type="button"
        class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-[14px] text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary"
        :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
        :aria-pressed="visible"
        @click="visible = !visible"
      >
        <EyeOff v-if="visible" :size="18" aria-hidden="true" /><Eye v-else :size="18" aria-hidden="true" />
      </button>
    </div>
    <p
      v-if="errorMessages || hint"
      :id="`${id}-ayuda`"
      :class="errorMessages ? 'campo-error' : 'text-xs text-muted-foreground'"
    >
      {{ Array.isArray(errorMessages) ? errorMessages.join(" ") : errorMessages || hint }}
    </p>
  </div>
</template>

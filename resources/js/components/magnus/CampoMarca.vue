<script setup lang="ts">
import { computed, useAttrs, useId } from "vue";
import { Input } from "@/components/ui/input";
import EtiquetaCampo from "./EtiquetaCampo.vue";
defineOptions({ inheritAttrs: false });
withDefaults(
  defineProps<{
    modelValue?: string | number;
    label?: string;
    errorMessages?: string | string[];
    hint?: string;
    textarea?: boolean;
  }>(),
  { modelValue: "" },
);
const emit = defineEmits<{ "update:modelValue": [value: string | number] }>();
const id = useId();
// La clase (por ejemplo mt-4) va al bloque del campo; el resto, al control.
const attrs = useAttrs();
const atributosControl = computed(() => {
  const { class: _clase, ...resto } = attrs;
  return resto;
});
</script>
<template>
  <div class="campo" :class="$attrs.class">
    <EtiquetaCampo v-if="label" :for="id" :required="atributosControl.required !== undefined && atributosControl.required !== false">{{ label }}</EtiquetaCampo
    ><textarea
      v-if="textarea"
      :id="id"
      :value="modelValue"
      v-bind="atributosControl"
      :aria-required="atributosControl.required !== undefined && atributosControl.required !== false ? true : undefined"
      class="campo-control"
      :aria-invalid="!!errorMessages"
      :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
      @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    /><input
      v-else-if="atributosControl.type === 'file'"
      :id="id"
      v-bind="atributosControl"
      :aria-required="atributosControl.required !== undefined && atributosControl.required !== false ? true : undefined"
      class="campo-control w-full min-w-0"
      :aria-invalid="!!errorMessages"
      :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
    /><Input
      v-else
      :id="id"
      :model-value="modelValue"
      v-bind="atributosControl"
      :aria-required="atributosControl.required !== undefined && atributosControl.required !== false ? true : undefined"
      :aria-invalid="!!errorMessages"
      :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
      @update:model-value="emit('update:modelValue', $event)"
    />
    <p
      v-if="errorMessages || hint"
      :id="`${id}-ayuda`"
      :class="errorMessages ? 'campo-error' : 'text-xs text-muted-foreground'"
    >
      {{ Array.isArray(errorMessages) ? errorMessages.join(" ") : errorMessages || hint }}
    </p>
  </div>
</template>

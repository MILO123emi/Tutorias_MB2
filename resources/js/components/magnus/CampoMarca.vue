<script setup lang="ts">
import { useId } from "vue";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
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
</script>
<template>
  <div class="campo">
    <Label v-if="label" :for="id">{{ label }}</Label
    ><textarea
      v-if="textarea"
      :id="id"
      :value="modelValue"
      v-bind="$attrs"
      class="campo-control"
      :aria-invalid="!!errorMessages"
      :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
      @input="emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    /><input
      v-else-if="$attrs.type === 'file'"
      :id="id"
      v-bind="$attrs"
      class="campo-control w-full min-w-0"
      :aria-invalid="!!errorMessages"
      :aria-describedby="errorMessages || hint ? `${id}-ayuda` : undefined"
    /><Input
      v-else
      :id="id"
      :model-value="modelValue"
      v-bind="$attrs"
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

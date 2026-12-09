<script setup>
import { computed, useId } from "vue";
import EtiquetaCampo from "./EtiquetaCampo.vue";
import {
  Select,
  SelectTrigger,
  SelectContent,
  SelectItem,
  SelectValue,
} from "@/components/ui/select";
const props = defineProps({
  modelValue: [String, Number, Object],
  label: String,
  hideLabel: Boolean,
  required: Boolean,
  items: { type: Array, default: () => [] },
  itemTitle: { type: String, default: "title" },
  itemValue: { type: String, default: "value" },
  returnObject: Boolean,
  clearable: Boolean,
  placeholder: String,
  // Texto de la opción que quita el filtro, p. ej. "Todos los campus".
  todos: { type: String, default: "Todas las opciones" },
  errorMessages: [String, Array],
});
const emit = defineEmits(["update:modelValue"]);
const id = useId();
const options = computed(() =>
  props.items.map((item, index) => ({
    key: String(index),
    text: typeof item === "object" ? item[props.itemTitle] : item,
    value: props.returnObject ? item : typeof item === "object" ? item[props.itemValue] : item,
  })),
);
const selected = computed(
  () =>
    options.value.find((item) =>
      props.returnObject
        ? item.value?.[props.itemValue] === props.modelValue?.[props.itemValue]
        : item.value === props.modelValue,
    )?.key ?? "__empty",
);
const update = (key) =>
  emit(
    "update:modelValue",
    key === "__empty" ? null : options.value.find((item) => item.key === key)?.value,
  );
</script>
<template>
  <div class="campo">
    <EtiquetaCampo :for="id" :required="required" :class="{ 'sr-only': hideLabel }">{{ label }}</EtiquetaCampo
    ><Select :required="required" :model-value="selected" @update:model-value="update"
      ><SelectTrigger
        :id="id"
        class="w-full"
        :aria-required="required || undefined"
        :aria-invalid="!!errorMessages"
        :aria-describedby="errorMessages ? `${id}-error` : undefined"
        ><SelectValue :placeholder="placeholder || 'Seleccione una opción'" /></SelectTrigger
      ><SelectContent
        ><SelectItem v-if="clearable || selected === '__empty'" value="__empty">{{
          clearable ? todos : placeholder || "Seleccione una opción"
        }}</SelectItem
        ><SelectItem v-for="item in options" :key="item.key" :value="item.key">{{
          item.text
        }}</SelectItem></SelectContent
      ></Select
    >
    <p v-if="errorMessages" :id="`${id}-error`" class="campo-error">
      {{ Array.isArray(errorMessages) ? errorMessages.join(" ") : errorMessages }}
    </p>
  </div>
</template>

<script setup>
import { computed, useId } from "vue";
import { Label } from "@/components/ui/label";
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
  items: { type: Array, default: () => [] },
  itemTitle: { type: String, default: "title" },
  itemValue: { type: String, default: "value" },
  returnObject: Boolean,
  clearable: Boolean,
  placeholder: String,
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
    <Label :for="id" :class="{ 'sr-only': hideLabel }">{{ label }}</Label
    ><Select :model-value="selected" @update:model-value="update"
      ><SelectTrigger
        :id="id"
        class="w-full"
        :aria-invalid="!!errorMessages"
        :aria-describedby="errorMessages ? `${id}-error` : undefined"
        ><SelectValue :placeholder="placeholder || 'Seleccioná una opción'" /></SelectTrigger
      ><SelectContent
        ><SelectItem v-if="clearable || selected === '__empty'" value="__empty">{{
          clearable ? "Todas las opciones" : placeholder || "Seleccioná una opción"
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

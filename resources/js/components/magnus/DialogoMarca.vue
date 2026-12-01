<script setup lang="ts">
import { Dialog, DialogContent, DialogTitle, DialogDescription } from "@/components/ui/dialog";
defineProps<{ modelValue: boolean; titulo: string; descripcion?: string }>();
defineEmits(["update:modelValue"]);
</script>
<template>
  <Dialog :open="modelValue" @update:open="$emit('update:modelValue', $event)"
    ><DialogContent
      ><DialogTitle class="pr-8 text-xl font-extrabold">{{ titulo }}</DialogTitle
      ><DialogDescription :class="{ 'sr-only': !descripcion }">{{
        descripcion || titulo
      }}</DialogDescription
      ><slot /></DialogContent
  ></Dialog>
</template>

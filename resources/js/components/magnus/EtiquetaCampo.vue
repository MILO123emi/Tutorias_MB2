<script setup>
import { Label } from "@/components/ui/label";
defineProps({ required: Boolean });
</script>
<template>
  <Label><slot /><span v-if="required" class="ml-1 text-red-600 dark:text-red-400" aria-hidden="true">*</span></Label>
</template>

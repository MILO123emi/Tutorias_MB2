<script setup>
import EstadoPill from "@/components/magnus/EstadoPill.vue";
defineProps({ estado: String, vista: { type: String, default: "tutor" } });
</script>
<template><EstadoPill :estado="estado" :vista="vista" /></template>

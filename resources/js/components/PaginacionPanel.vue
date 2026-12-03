<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({ links: Array });
</script>

<template>
  <nav v-if="links?.length > 3" class="pagination mt-6 flex flex-wrap gap-2" aria-label="Páginas">
    <template v-for="(link, index) in links" :key="index">
      <Link v-if="link.url" :href="link.url" class="chip" preserve-scroll
        :aria-current="link.active ? 'page' : undefined" v-html="link.label" />
      <span v-else class="chip" aria-disabled="true" v-html="link.label" />
    </template>
  </nav>
</template>

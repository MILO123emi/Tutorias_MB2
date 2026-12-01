<script setup lang="ts">
import { Monitor, Moon, Sun } from "@lucide/vue";
import { useAppearance } from "@/composables/useAppearance";

const { appearance, updateAppearance } = useAppearance();

const tabs = [
  { value: "light", Icon: Sun, label: "Claro" },
  { value: "dark", Icon: Moon, label: "Oscuro" },
  { value: "system", Icon: Monitor, label: "Sistema" },
] as const;
</script>

<template>
  <div class="tab-bar max-w-md" style="--tabs: 3" aria-label="Tema">
    <span
      class="tab-indicator"
      :style="{
        transform: `translateX(${tabs.findIndex((tab) => tab.value === appearance) * 100}%)`,
      }"
      aria-hidden="true"
    /><button
      v-for="{ value, Icon, label } in tabs"
      :key="value"
      :aria-pressed="appearance === value"
      class="flex items-center justify-center gap-2"
      @click="updateAppearance(value)"
    >
      <component :is="Icon" :size="18" /><span>{{ label }}</span>
    </button>
  </div>
</template>

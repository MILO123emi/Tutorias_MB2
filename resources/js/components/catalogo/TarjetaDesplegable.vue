<script setup>
import { ChevronDown } from "@lucide/vue";
import { Collapsible, CollapsibleContent, CollapsibleTrigger } from "@/components/ui/collapsible";

// Tarjeta que se abre sobre sí misma: el contenido sale dentro de la tarjeta, no en otra página.
defineProps({ titulo: String, descripcion: String, icono: [Object, Function], abierta: Boolean });
defineEmits(["update:abierta"]);
</script>

<template>
    <Collapsible
        :open="abierta"
        class="tarjeta min-w-0 self-start overflow-hidden"
        @update:open="$emit('update:abierta', $event)"
    >
        <CollapsibleTrigger
            class="flex min-h-16 w-full items-center gap-3 p-4 text-left outline-none focus-visible:ring-2 focus-visible:ring-primary"
        >
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <component :is="icono" :size="20" aria-hidden="true" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-base font-extrabold">{{ titulo }}</span>
                <span class="block text-sm text-muted-foreground">{{ descripcion }}</span>
            </span>
            <ChevronDown
                :size="20"
                aria-hidden="true"
                class="shrink-0 text-muted-foreground transition-transform duration-200 motion-reduce:transition-none"
                :class="{ 'rotate-180': abierta }"
            />
        </CollapsibleTrigger>
        <CollapsibleContent
            class="border-t px-4 pb-4 pt-4 data-[state=open]:animate-in data-[state=open]:fade-in-0 motion-reduce:animate-none"
        >
            <slot />
        </CollapsibleContent>
    </Collapsible>
</template>

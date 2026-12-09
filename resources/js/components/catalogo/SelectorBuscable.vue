<script setup>
import { computed, ref, useId } from "vue";
import { ChevronDown } from "@lucide/vue";
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxViewport,
} from "reka-ui";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";

// Selector con buscador para listas largas (carreras): escribir filtra las opciones.
const props = defineProps({
    modelValue: [Number, String],
    label: String,
    required: Boolean,
    // Cada opción: { id, titulo }
    items: { type: Array, default: () => [] },
    placeholder: { type: String, default: "Escriba para buscar…" },
    vacio: { type: String, default: "No hay resultados." },
    errorMessages: [String, Array],
});
const emit = defineEmits(["update:modelValue"]);
const id = useId();
const texto = ref("");
const normalizar = (valor) =>
    String(valor ?? "")
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase();
const resultados = computed(() => {
    const buscado = normalizar(texto.value.trim());
    return buscado ? props.items.filter((i) => normalizar(i.titulo).includes(buscado)) : props.items;
});
const tituloDe = (valor) => props.items.find((i) => i.id === valor)?.titulo ?? "";
const elegir = (valor) => {
    texto.value = "";
    emit("update:modelValue", valor ?? null);
};
</script>

<template>
    <div class="campo">
        <EtiquetaCampo :for="id" :required="required">{{ label }}</EtiquetaCampo>
        <ComboboxRoot
            :model-value="modelValue ?? undefined"
            ignore-filter
            open-on-focus
            reset-search-term-on-blur
            @update:model-value="elegir"
        >
            <ComboboxAnchor class="campo-control flex items-center gap-2 !py-0">
                <ComboboxInput
                    :id="id"
                    v-model="texto"
                    class="min-h-11 min-w-0 flex-1 bg-transparent text-sm text-foreground outline-none"
                    :display-value="tituloDe"
                    :placeholder="placeholder"
                    :required="required"
                    :aria-required="required || undefined"
                    :aria-invalid="!!errorMessages"
                    :aria-describedby="errorMessages ? `${id}-error` : undefined"
                />
                <ChevronDown :size="16" class="shrink-0 text-muted-foreground" aria-hidden="true" />
            </ComboboxAnchor>
            <ComboboxPortal>
                <ComboboxContent
                    position="popper"
                    :side-offset="6"
                    class="z-[60] max-h-72 w-[var(--reka-combobox-trigger-width)] overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg"
                >
                    <ComboboxViewport class="max-h-72 overflow-y-auto p-1">
                        <ComboboxEmpty class="px-3 py-2 text-sm text-muted-foreground">{{ vacio }}</ComboboxEmpty>
                        <ComboboxItem
                            v-for="item in resultados"
                            :key="item.id"
                            :value="item.id"
                            class="cursor-pointer rounded-lg px-3 py-2 text-sm outline-none data-[highlighted]:bg-accent data-[state=checked]:font-bold"
                        >
                            {{ item.titulo }}
                        </ComboboxItem>
                    </ComboboxViewport>
                </ComboboxContent>
            </ComboboxPortal>
        </ComboboxRoot>
        <p v-if="errorMessages" :id="`${id}-error`" class="campo-error">
            {{ Array.isArray(errorMessages) ? errorMessages.join(" ") : errorMessages }}
        </p>
    </div>
</template>

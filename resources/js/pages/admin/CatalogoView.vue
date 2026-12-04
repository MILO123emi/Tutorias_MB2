<script setup>
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BloqueCatalogo from "@/components/catalogo/BloqueCatalogo.vue";

defineProps({ carreras: Array, facultades: Array });
</script>

<template>
    <div>
        <BandaMarca title="Agregar clases" subtitle="Cree, edite, elimine y consulte las clases y las facultades." />
        <div class="contenedor pagina space-y-10 pt-6">
            <BloqueCatalogo tipo="clase" :carreras="carreras" :facultades="facultades" />
            <BloqueCatalogo tipo="facultad" :carreras="carreras" :facultades="facultades" />
        </div>
    </div>
</template>

<script setup>
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BloqueCatalogo from "@/components/catalogo/BloqueCatalogo.vue";

defineProps({ carreras: Array });
</script>

<template>
    <div>
        <BandaMarca title="Agregar clases" subtitle="Cree, edite, elimine y consulte las clases y las carreras." />
        <div class="contenedor pagina space-y-10 pt-6">
            <BloqueCatalogo tipo="clase" :carreras="carreras" />
            <BloqueCatalogo tipo="carrera" :carreras="carreras" />
        </div>
    </div>
</template>

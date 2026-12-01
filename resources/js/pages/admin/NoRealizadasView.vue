<script setup>
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EmptyState from "../../components/EmptyState.vue";

const props = defineProps({ noRealizadas: Object, filtros: Object });
const form = reactive({
  tipo: props.filtros?.tipo ?? "",
  revisado: props.filtros?.revisado ?? "",
  desde: props.filtros?.desde ?? "",
  hasta: props.filtros?.hasta ?? "",
});
const filtrar = () =>
  router.get(
    "/admin/no-realizadas",
    Object.fromEntries(Object.entries(form).filter(([, value]) => value !== "")),
    { preserveState: true, preserveScroll: true },
  );
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
</script>

<template>
  <div>
    <BandaMarca
      title="Tutorías no realizadas"
      subtitle="Consultá cancelaciones, ausencias y vencimientos."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <form class="tarjeta filtros p-5 mb-6" @submit.prevent="filtrar">
        <SelectMarca
          v-model="form.tipo"
          label="Tipo"
          clearable
          :items="[
            'CANCELADA_TUTOR',
            'CANCELADA_ESTUDIANTE',
            'NO_ASISTIO_ESTUDIANTE',
            'NO_ASISTIO_TUTOR',
            'SIN_CONFIRMAR',
          ]"
        />
        <SelectMarca
          v-model="form.revisado"
          label="Revisión"
          clearable
          :items="[
            { title: 'Pendientes', value: '0' },
            { title: 'Revisadas', value: '1' },
          ]"
        />
        <CampoMarca v-model="form.desde" type="date" label="Desde" />
        <CampoMarca v-model="form.hasta" type="date" label="Hasta" />
        <BotonMarca type="submit" class="boton-marca btn-contorno">Filtrar</BotonMarca>
      </form>
      <CargaLista>
        <ListaAnimada tag="section" class="grilla" aria-label="Tutorías no realizadas">
          <article
            v-for="(item, index) in noRealizadas?.data ?? []"
            :data-index="index"
            :key="item.id"
            class="tarjeta p-5"
            data-enter
          >
            <div class="flex items-center justify-between" style="gap: 8px">
              <h2 class="titulo-seccion">{{ item.tipo.replaceAll("_", " ") }}</h2>
              <EstadoPill :estado="item.revisado ? 'REVISADA' : 'PENDIENTE'" />
            </div>
            <p class="text-sm text-muted-foreground mt-2">
              {{ item.tutoria?.estudiante?.name }} · {{ item.tutoria?.materia?.nombre }} ·
              {{ item.tutoria?.fecha }}
            </p>
            <p>{{ item.tutoria?.tema }}</p>
            <p v-if="item.motivo_para_admin" class="info-suave">{{ item.motivo_para_admin }}</p>
          </article>
        </ListaAnimada>
        <EmptyState
          v-if="!noRealizadas?.data?.length"
          texto="No hay tutorías no realizadas con esos filtros."
        />
        <nav class="pagination mt-6" aria-label="Páginas">
          <a
            v-for="link in noRealizadas?.meta?.links ?? []"
            :key="link.label"
            :href="link.url || undefined"
            class="chip"
            :aria-current="link.active ? 'page' : undefined"
            @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })"
            v-html="link.label"
          />
        </nav>
      </CargaLista>
    </section>
  </div>
</template>

<script setup>
import { reactive } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EmptyState from "../../components/EmptyState.vue";

const props = defineProps({ eventos: Object, filtros: Object });
const form = reactive({
  tipo_evento: props.filtros?.tipo_evento ?? "",
  entidad: props.filtros?.entidad ?? "",
  pendientes: props.filtros?.pendientes ?? "",
  desde: props.filtros?.desde ?? "",
  hasta: props.filtros?.hasta ?? "",
});
const filtrar = () =>
  router.get(
    "/admin/bitacora",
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
      title="Bitácora"
      subtitle="Eventos registrados y pendientes de atención."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <form class="tarjeta filtros p-5 mb-6" @submit.prevent="filtrar">
        <CampoMarca v-model="form.tipo_evento" label="Tipo de evento" />
        <CampoMarca v-model="form.entidad" label="Entidad" />
        <SelectMarca
          v-model="form.pendientes"
          label="Atención"
          clearable
          :items="[
            { title: 'Pendientes', value: '1' },
            { title: 'Todos', value: '0' },
          ]"
        />
        <CampoMarca v-model="form.desde" type="date" label="Desde" />
        <CampoMarca v-model="form.hasta" type="date" label="Hasta" />
        <BotonMarca type="submit" class="boton-marca btn-contorno">Filtrar</BotonMarca>
      </form>
      <CargaLista
        ><div>
          <div class="tarjeta hidden overflow-hidden md:block">
            <table class="tabla-bitacora">
              <thead>
                <tr>
                  <th>Evento</th>
                  <th>Actor y entidad</th>
                  <th>Detalle</th>
                  <th>Atención</th>
                </tr>
              </thead>
              <ListaAnimada tag="tbody">
                <tr
                  v-for="(evento, index) in eventos?.data ?? []"
                  :data-index="index"
                  data-enter
                  :key="evento.id"
                >
                  <td class="font-bold">{{ evento.tipo_evento.replaceAll("_", " ") }}</td>
                  <td>
                    {{ evento.actor?.name || "Sistema" }}<br /><span
                      class="text-xs text-muted-foreground"
                      >{{ evento.entidad || "Sin entidad" }} · #{{ evento.entidad_id || "—" }}</span
                    >
                  </td>
                  <td>{{ evento.detalle }}</td>
                  <td>
                    <EstadoPill
                      v-if="evento.requiere_atencion"
                      :estado="evento.revisado ? 'REVISADO' : 'PENDIENTE'"
                    /><span v-else>—</span>
                  </td>
                </tr>
              </ListaAnimada>
            </table>
          </div>
          <ListaAnimada tag="section" class="grid gap-4 md:hidden" aria-label="Eventos de bitácora">
            <article
              v-for="(evento, index) in eventos?.data ?? []"
              :data-index="index"
              data-enter
              :key="evento.id"
              class="tarjeta p-5"
            >
              <h2 class="titulo-seccion">{{ evento.tipo_evento.replaceAll("_", " ") }}</h2>
              <p class="mt-3 text-sm text-muted-foreground">
                {{ evento.actor?.name || "Sistema" }} · {{ evento.entidad || "Sin entidad" }} · #{{
                  evento.entidad_id || "—"
                }}
              </p>
              <p class="my-4">{{ evento.detalle }}</p>
              <EstadoPill
                v-if="evento.requiere_atencion"
                :estado="evento.revisado ? 'REVISADO' : 'PENDIENTE'"
              />
            </article>
          </ListaAnimada>
        </div>
        <EmptyState v-if="!eventos?.data?.length" texto="No hay eventos con esos filtros." />
        <nav class="pagination mt-6" aria-label="Páginas">
          <a
            v-for="link in eventos?.meta?.links ?? []"
            :key="link.label"
            :href="link.url || undefined"
            class="chip"
            :aria-current="link.active ? 'page' : undefined"
            @click.prevent="link.url && router.visit(link.url, { preserveScroll: true })"
            v-html="link.label"
          /></nav
      ></CargaLista>
    </section>
  </div>
</template>

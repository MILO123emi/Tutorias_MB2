<script setup>
import { fechaLarga } from "@/lib/fechas";
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import UserAvatar from "../../components/UserAvatar.vue";
import EmptyState from "../../components/EmptyState.vue";
import BandaMarca from "@/components/magnus/BandaMarca.vue";

const props = defineProps({ tutor: Object, bloques: Object });

// Formatos de fecha y hora (es-HN)
const pad = (n) => String(n).padStart(2, "0");
const cap = (s) => s.charAt(0).toUpperCase() + s.slice(1);
const desdeIso = (iso) => {
  const [y, m, d] = iso.split("-").map(Number);
  return new Date(y, m - 1, d);
};
const fmt = (o) => new Intl.DateTimeFormat("es-HN", o);
const horaTexto = (h) => `${pad(h)}:00`;
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`;
const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");
const diaCorto = (iso) => cap(fmt({ weekday: "short" }).format(desdeIso(iso)).replace(".", ""));
const diaNumero = (iso) => String(desdeIso(iso).getDate());
const modalidadYLugar = (m, lugar) =>
  lugar ? `${modalidadTexto(m)} · ${lugar}` : modalidadTexto(m);
const isoLocal = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

const tutor = computed(() =>
  props.tutor?.data
    ? {
        ...props.tutor.data,
        carrera: props.tutor.data.carrera?.nombre ?? "",
        promedio: Number(props.tutor.data.promedio_calificacion ?? 0),
        totalCalificaciones: props.tutor.data.total_calificaciones,
        totalCumplidas: props.tutor.data.total_cumplidas,
      }
    : null,
);
const bloques = computed(() =>
  (props.bloques?.data ?? []).map((b) => ({
    ...b,
    clave: `${b.fecha}#${b.hora_inicio}`,
    horaInicio: b.hora_inicio,
    horaFin: b.hora_fin,
    lugar: b.lugar_o_enlace,
  })),
);
const fechas = computed(() => [...new Set(bloques.value.map((b) => b.fecha))]);

const fecha = ref(null);
const elegido = ref(null);
const fechaActiva = computed(
  () => fecha.value ?? bloques.value.find((b) => b.disponible)?.fecha ?? fechas.value[0],
);
const delDia = computed(() => bloques.value.filter((b) => b.fecha === fechaActiva.value));

const esNuevo = computed(() => (tutor.value?.totalCalificaciones ?? 0) < 3);
const elegirFecha = (f) => {
  fecha.value = f;
  elegido.value = null;
};
const elegirBloque = (b) => {
  if (b.disponible) elegido.value = b;
};
const estilo = (b) =>
  !b.disponible ? "ocupado" : elegido.value?.clave === b.clave ? "elegido" : "libre";
const estadoTexto = (b) =>
  ({ ocupado: "Ocupado", elegido: "Elegido", libre: "Disponible" })[estilo(b)];

const volver = () => window.history.back();

const solicitar = () => {
  const b = elegido.value;
  router.get(`/estudiante/tutores/${tutor.value.id}/solicitar`, {
    fecha: b.fecha,
    hora: b.hora_inicio,
  });
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import { ChevronLeft, Star } from "@lucide/vue";
</script>

<template>
  <div>
    <div v-if="tutor">
      <div class="encabezado-perfil">
        <BandaMarca :title="tutor.name" :subtitle="tutor.carrera">
          <template #acciones>
            <button class="btn-vidrio boton-icono" aria-label="Volver" @click="volver">
              <ChevronLeft size="24" />
            </button>
          </template>

          <template #extra
            ><div class="mt-6 flex flex-col items-center text-center pt-2 pb-4">
              <UserAvatar :size="112" :ring="3" :src="tutor.foto_url" :nombre="tutor.name" />
              <div class="btn-vidrio pill mt-3 gap-2">
                <template v-if="esNuevo">
                  <span class="font-bold">Nuevo</span>
                  <span class="text-xs" style="color: #d8e3ff">menos de 3 calificaciones</span>
                </template>
                <template v-else>
                  <Star size="18" />
                  <span class="font-bold">{{ tutor.promedio.toFixed(1) }}</span>
                  <span class="text-xs" style="color: #d8e3ff"
                    >{{ tutor.totalCalificaciones }} calificaciones</span
                  >
                </template>
              </div>
            </div></template
          >
        </BandaMarca>
      </div>

      <div class="contenido-flotante">
        <div class="contenedor perfil-grid">
          <!-- Datos del tutor -->
          <aside class="tarjeta p-5 self-start">
            <div class="text-xs text-muted-foreground font-bold">Materias</div>
            <div class="flex flex-wrap mt-2" style="gap: 6px">
              <span v-for="m in tutor.materias" :key="m.id" class="chip chip-materia">{{
                m.nombre
              }}</span>
            </div>
            <p v-if="tutor.bio" class="text-sm mt-3 mb-0">{{ tutor.bio }}</p>
            <span v-if="tutor.totalCumplidas" class="pill pill-amarillo mt-3">
              {{ tutor.totalCumplidas }}
              {{ tutor.totalCumplidas === 1 ? "tutoría dada" : "tutorías dadas" }}
            </span>
          </aside>

          <!-- Agenda -->
          <section class="pb-4">
            <div v-if="!bloques.length" class="tarjeta">
              <EmptyState texto="Este tutor todavía no tiene horarios para reservar." />
            </div>
            <template v-else>
              <h2 class="titulo-seccion mt-1">Elegí una fecha</h2>
              <div class="fechas mt-2">
                <button
                  v-for="f in fechas"
                  :key="f"
                  class="fecha"
                  :class="{ on: f === fechaActiva }"
                  @click="elegirFecha(f)"
                >
                  <span class="n">{{ diaCorto(f) }}</span
                  ><span class="d">{{ diaNumero(f) }}</span>
                </button>
              </div>

              <h2 class="titulo-seccion mt-5">Bloques del día</h2>
              <div class="flex mt-2" style="gap: 8px">
                <span class="pill pill-verde">Libre</span
                ><span class="pill pill-amarillo">Ocupado</span
                ><span class="pill pill-azul">Elegido</span>
              </div>
              <div class="bloques mt-3">
                <button
                  v-for="b in delDia"
                  :key="b.clave"
                  class="bloque"
                  data-enter
                  :class="estilo(b)"
                  :disabled="!b.disponible"
                  :aria-pressed="elegido?.clave === b.clave"
                  @click="elegirBloque(b)"
                >
                  <span class="h">{{ rangoHoras(b.horaInicio, b.horaFin) }}</span>
                  <span class="m">{{ modalidadTexto(b.modalidad) }} · {{ estadoTexto(b) }}</span>
                </button>
              </div>

              <div v-if="elegido" class="info-suave mt-3">
                <div class="font-bold" style="color: var(--primary)">
                  {{ modalidadYLugar(elegido.modalidad, elegido.lugar) }}
                </div>
                <div class="text-xs text-muted-foreground mt-1">
                  {{ fechaLarga(elegido.fecha) }} ·
                  {{ rangoHoras(elegido.horaInicio, elegido.horaFin) }}
                </div>
              </div>
            </template>
          </section>
        </div>
      </div>

      <div class="contenedor pagina" style="padding-top: 0">
        <div class="tarjeta p-4 perfil-cta">
          <BotonMarca class="boton-marca btn-primario" :disabled="!elegido" @click="solicitar">
            {{ elegido ? "Solicitar tutoría" : "Elegí un bloque para solicitar" }}
          </BotonMarca>
        </div>
      </div>
    </div>

    <div v-else class="contenedor pagina pt-10">
      <EmptyState
        mascota="pensando"
        texto="Este tutor ya no está disponible."
        accion="Volver a explorar"
        @accion="router.visit('/estudiante/explorar')"
      />
    </div>
  </div>
</template>

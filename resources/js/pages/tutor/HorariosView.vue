<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import PublicarHorarioDialog from "../../components/PublicarHorarioDialog.vue";
import { mensajeError } from "@/lib/errores";

const DIAS = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado"];
const DIAS_CORTOS = ["Lun", "Mar", "Mié", "Jue", "Vie", "Sáb"];
const HORAS = Array.from({ length: 14 }, (_, i) => 7 + i); // 7:00 a 20:00 (inicio del bloque)
const horaTexto = (h) => `${String(h).padStart(2, "0")}:00`;
const rangoHoras = (a, b) => `${horaTexto(a)} – ${horaTexto(b)}`;
const modalidadTexto = (m) => (String(m).toUpperCase() === "VIRTUAL" ? "Virtual" : "Presencial");

// reservas: cuántas tutorías confirmadas (de hoy en adelante) hay por bloque, con la clave "dia:hora".
const props = defineProps({ bloques: Object, reservas: { type: Object, default: () => ({}) } });
const reservasDe = (b) => (b ? (props.reservas?.[`${b.diaSemana}:${b.horaInicio}`] ?? 0) : 0);
const bloques = ref(
  (props.bloques?.data ?? []).map((b) => ({
    diaSemana: b.dia_semana,
    horaInicio: b.hora_inicio,
    modalidad: b.modalidad,
    lugar: b.lugar_o_enlace ?? "",
  })),
);
const dia = ref(1); // 1 = lunes … 6 = sábado

const delDia = computed(() => bloques.value.filter((b) => b.diaSemana === dia.value));
const publicadoEn = (hora) => delDia.value.find((b) => b.horaInicio === hora);
const cuenta = (d) => bloques.value.filter((b) => b.diaSemana === d).length;
const resumen = computed(() => {
  const n = delDia.value.length;
  const texto =
    n === 0
      ? "sin horarios publicados"
      : `${n} ${n === 1 ? "horario publicado" : "horarios publicados"}`;
  return `${DIAS[dia.value - 1]} · ${texto}`;
});

// Hora libre → diálogo para publicar. Hora publicada → confirmar que se quita.
const publicar = ref({ abierto: false, hora: 7 });
const quitar = ref({ abierto: false, bloque: null });
const snack = ref({ abierto: false, texto: "" });
const avisar = (texto) => (snack.value = { abierto: true, texto });
const guardando = ref(false);
const guardar = () =>
  router.put(
    "/tutor/horarios",
    {
      bloques: bloques.value.map((b) => ({
        dia_semana: b.diaSemana,
        hora_inicio: b.horaInicio,
        modalidad: b.modalidad,
        lugar_o_enlace: b.lugar || null,
      })),
    },
    {
      preserveScroll: true,
      onStart: () => (guardando.value = true),
      onFinish: () => (guardando.value = false),
      onError: (errors) => avisar(mensajeError(errors, "No se pudieron guardar los horarios.")),
    },
  );

const alTocar = (hora) => {
  const b = publicadoEn(hora);
  if (b) quitar.value = { abierto: true, bloque: b };
  else publicar.value = { abierto: true, hora };
};

const confirmarPublicar = ({ modalidad, lugar }) => {
  bloques.value = bloques.value.filter(
    (b) => !(b.diaSemana === dia.value && b.horaInicio === publicar.value.hora),
  );
  bloques.value.push({ diaSemana: dia.value, horaInicio: publicar.value.hora, modalidad, lugar });
  guardar();
};

const avisoReservas = computed(() => {
  const n = reservasDe(quitar.value.bloque);
  if (!n) return "";
  return n === 1
    ? "Este bloque tiene 1 reserva activa. Quitarlo no la cancela: seguirá en su agenda y deberá atenderla o cancelarla desde Agenda. Solo se bloquean las reservas nuevas."
    : `Este bloque tiene ${n} reservas activas. Quitarlo no las cancela: seguirán en su agenda y deberá atenderlas o cancelarlas desde Agenda. Solo se bloquean las reservas nuevas.`;
});

const confirmarQuitar = () => {
  const b = quitar.value.bloque;
  if (!b) return;
  bloques.value = bloques.value.filter((x) => x !== b);
  quitar.value.abierto = false;
  guardar();
};
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import Aviso from "@/components/magnus/Aviso.vue";

import DialogoMarca from "@/components/magnus/DialogoMarca.vue";
</script>
<template>
  <div>
    <BandaMarca
      title="Mis horarios"
      subtitle="Elija un bloque libre para publicarlo. Toque uno publicado para quitarlo."
      ><div class="tab-bar dias-horario" style="--tabs: 6">
        <span
          class="tab-indicator"
          :style="{ transform: `translateX(${(dia - 1) * 100}%)` }"
          aria-hidden="true"
        /><button
          v-for="(corto, i) in DIAS_CORTOS"
          :key="corto"
          :aria-pressed="dia === i + 1"
          @click="dia = i + 1"
        >
          <span>{{ corto }}</span
          ><small class="block">{{ cuenta(i + 1) }}</small>
        </button>
      </div></BandaMarca
    >
    <div class="contenedor pagina">
      <h2 class="titulo-seccion mb-5">
        <span class="resumen-dia">{{ resumen }}</span
        ><span class="resumen-semana">Semana completa</span>
      </h2>
      <EstadoVacio
        v-if="!bloques.length"
        class="vacio-compacto mb-4"
        mascota="feliz"
        texto="Todavía no ha publicado horarios. Toque un bloque libre para publicar el primero."
      />
      <div class="tarjeta p-4">
        <div class="semana-cabecera">
          <span>Hora</span><span v-for="d in DIAS_CORTOS" :key="d">{{ d }}</span>
        </div>
        <div v-for="h in HORAS" :key="h" class="semana-fila" data-enter>
          <span class="hora">{{ horaTexto(h) }}</span
          ><button
            v-for="d in 6"
            :key="d"
            class="celda"
            :class="{
              publicada: bloques.some((b) => b.diaSemana === d && b.horaInicio === h),
              'dia-visible': d === dia,
            }"
            :aria-label="`${DIAS[d - 1]}, ${horaTexto(h)}: ${bloques.some((b) => b.diaSemana === d && b.horaInicio === h) ? 'Quitar horario publicado' : 'Publicar horario libre'}`"
            @click="
              dia = d;
              alTocar(h);
            "
          >
            <template v-if="bloques.some((b) => b.diaSemana === d && b.horaInicio === h)"
              ><span class="font-bold">{{
                modalidadTexto(
                  bloques.find((b) => b.diaSemana === d && b.horaInicio === h).modalidad,
                )
              }}</span
              ><span class="lugar">{{
                bloques.find((b) => b.diaSemana === d && b.horaInicio === h).lugar
              }}</span></template
            ><template v-else>+ Libre</template>
          </button>
        </div>
      </div>
    </div>
    <PublicarHorarioDialog
      v-model="publicar.abierto"
      :dia="dia"
      :hora="publicar.hora"
      @publicar="confirmarPublicar"
    /><DialogoMarca
      v-model="quitar.abierto"
      titulo="¿Quitar este horario?"
      descripcion="Los estudiantes ya no podrán reservar en este horario."
      ><p v-if="quitar.bloque" class="text-sm">
        {{ DIAS[quitar.bloque.diaSemana - 1] }},
        {{ rangoHoras(quitar.bloque.horaInicio, quitar.bloque.horaInicio + 1) }} ·
        {{ modalidadTexto(quitar.bloque.modalidad)
        }}<template v-if="quitar.bloque.lugar"> · {{ quitar.bloque.lugar }}</template>
      </p>
      <p v-if="avisoReservas" class="info-suave" role="note">{{ avisoReservas }}</p>
      <div class="acciones-dialogo">
        <BotonMarca variante="contorno" @click="quitar.abierto = false">Cancelar</BotonMarca
        ><BotonMarca variante="peligro" :cargando="guardando" @click="confirmarQuitar">Quitar</BotonMarca>
      </div></DialogoMarca
    ><Aviso v-model="snack.abierto" timeout="2200">{{ snack.texto }}</Aviso>
  </div>
</template>

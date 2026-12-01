<script setup>
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";

const props = defineProps({ materias: Object, postulacion: Object, nombreCarrera: String });
const materiasCarrera = computed(() => props.materias?.data ?? []);
const postulacion = computed(() => props.postulacion?.data ?? null);
const MI_CARRERA = props.nombreCarrera || "tu carrera";

const LIMITES = { bio: 1000, lugar: 255, materias: 10 };

const bio = ref("");
const lugar = ref("");
const enlace = ref("");
const seleccionadas = ref([]);
const errores = ref({});
const enviando = ref(false);

const snack = ref({ abierto: false, texto: "", error: false });

// Mismo reglamento que SolicitarPostulacionRequest.
const urlValida = (v) => {
  try {
    const u = new URL(v);
    return ["http:", "https:"].includes(u.protocol);
  } catch {
    return false;
  }
};

const validar = () => {
  const e = {};
  if (!seleccionadas.value.length) e.materias = "Elegí al menos una materia.";
  else if (seleccionadas.value.length > LIMITES.materias)
    e.materias = `Podés elegir hasta ${LIMITES.materias} materias.`;
  if (enlace.value.trim() && !urlValida(enlace.value.trim()))
    e.enlace = "Escribí un enlace válido (https://…).";
  errores.value = e;
  return !Object.keys(e).length;
};

const alternar = (m) => {
  const i = seleccionadas.value.indexOf(m.id);
  if (i >= 0) seleccionadas.value.splice(i, 1);
  else seleccionadas.value.push(m.id);
  delete errores.value.materias;
};

const enviar = () => {
  if (!validar()) return;
  enviando.value = true;
  router.post(
    "/estudiante/postulacion",
    {
      bio: bio.value,
      lugar_presencial_default: lugar.value,
      enlace_virtual_default: enlace.value,
      materias: seleccionadas.value,
    },
    {
      preserveScroll: true,
      onError: (errors) => {
        snack.value = {
          abierto: true,
          texto: errors.general || "Revisá los datos de la postulación.",
          error: true,
        };
      },
      onFinish: () => {
        enviando.value = false;
      },
    },
  );
};

const ESTADOS = {
  PENDIENTE: {
    icono: Hourglass,
    pill: "pill-amarillo",
    titulo: "Postulación en revisión",
    texto: "Bienestar está revisando tu postulación. Te avisaremos cuando haya respuesta.",
  },
  APROBADO: {
    icono: BadgeCheck,
    pill: "pill-verde",
    titulo: "¡Ya sos tutor!",
    texto:
      "Tu postulación fue aprobada. Publicá tus horarios para que los estudiantes puedan reservar.",
  },
  INACTIVO: {
    icono: UserRoundX,
    pill: "pill-gris",
    titulo: "Perfil de tutor inactivo",
    texto: "Tu perfil de tutor está inactivo. Comunicate con Bienestar.",
  },
  RECHAZADO: {
    icono: CircleX,
    pill: "pill-rojo",
    titulo: "Postulación rechazada",
    texto: "Podés corregirla y volver a postularte.",
  },
};
const NOMBRE_PILL = {
  PENDIENTE: "Pendiente",
  APROBADO: "Aprobada",
  INACTIVO: "Inactivo",
  RECHAZADO: "Rechazada",
};

const estado = computed(() => postulacion.value?.estado);
const info = computed(() => ESTADOS[estado.value]);
// Con PENDIENTE / APROBADO / INACTIVO la API responde 409: se oculta el formulario. Rechazada puede volver a postular.
const puedePostular = computed(() => !postulacion.value || estado.value === "RECHAZADO");
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import Aviso from "@/components/magnus/Aviso.vue";
import { Hourglass, BadgeCheck, UserRoundX, CircleX } from "@lucide/vue";
import Mascota from "@/components/magnus/Mascota.vue";
import { Checkbox } from "@/components/ui/checkbox";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
</script>

<template>
  <div>
    <BandaMarca
      title="Postularme como tutor"
      subtitle="Compartí lo que sabés con tu carrera."
      back="/estudiante/mis-tutorias"
      corto
    />

    <div class="contenedor pagina" style="max-width: 900px">
      <div class="mb-6 flex items-center gap-6">
        <Mascota tipo="libros" class="w-28 shrink-0" />
        <div>
          <h2 class="text-xl font-extrabold">Lo que sabés puede ayudar a alguien más.</h2>
          <p class="mt-2 text-sm text-muted-foreground">
            Postulate y compartí tus conocimientos con tu comunidad.
          </p>
        </div>
      </div>
      <!-- Estado de la postulación -->
      <div v-if="postulacion" class="tarjeta p-5 mt-4">
        <div class="flex items-center" style="gap: 12px">
          <component :is="info.icono" :size="32" class="shrink-0 text-primary" aria-hidden="true" />
          <div style="flex: 1; min-width: 0">
            <div class="text-base font-bold">{{ info.titulo }}</div>
            <div class="text-xs text-muted-foreground mt-1">{{ info.texto }}</div>
          </div>
          <EstadoPill :estado="estado" />
        </div>
        <div v-if="estado === 'RECHAZADO' && postulacion.motivo_rechazo" class="info-suave mt-3">
          Motivo: {{ postulacion.motivo_rechazo }}
        </div>
        <div v-if="postulacion.materias?.length" class="flex flex-wrap mt-3" style="gap: 8px">
          <span v-for="m in postulacion.materias" :key="m.id" class="chip chip-materia">{{
            m.nombre
          }}</span>
        </div>
      </div>

      <!-- Formulario -->
      <div v-if="puedePostular" class="tarjeta mt-4 p-6">
        <div class="info-suave mb-4">
          Solo podés postularte en materias de tu carrera ({{ MI_CARRERA }}). Bienestar revisa cada
          postulación antes de aprobarla.
        </div>

        <h2 class="titulo-seccion mb-2">¿En qué materias podés ayudar?</h2>
        <div class="grid gap-3 sm:grid-cols-2">
          <label
            v-for="m in materiasCarrera"
            :key="m.id"
            class="tarjeta flex cursor-pointer items-center gap-3 p-4"
            :class="{ 'ring-2 ring-primary': seleccionadas.includes(m.id) }"
            ><Checkbox
              :model-value="seleccionadas.includes(m.id)"
              :aria-label="m.nombre"
              @update:model-value="alternar(m)"
            /><span class="text-sm font-bold">{{ m.nombre }}</span></label
          >
        </div>
        <p
          class="text-sm text-muted-foreground mt-2 mb-0"
          :style="errores.materias ? 'color: var(--rojo)' : ''"
        >
          {{ errores.materias || `${seleccionadas.length} de ${LIMITES.materias} materias` }}
        </p>

        <h2 class="titulo-seccion mt-6 mb-2">Sobre vos</h2>
        <CampoMarca
          textarea
          v-model="bio"
          label="Presentación (opcional)"
          placeholder="Contá tu experiencia y cómo explicás."
          rows="3"
          :maxlength="LIMITES.bio"
        />
        <CampoMarca
          v-model="lugar"
          class="mt-4"
          label="Lugar presencial habitual (opcional)"
          placeholder="Biblioteca, cafetería…"
          :maxlength="LIMITES.lugar"
        />
        <CampoMarca
          v-model="enlace"
          class="mt-4"
          label="Enlace virtual habitual (opcional)"
          placeholder="https://meet.google.com/…"
          :maxlength="LIMITES.lugar"
          inputmode="url"
          :error-messages="errores.enlace"
          @update:model-value="delete errores.enlace"
        />

        <BotonMarca class="boton-marca btn-primario mt-6" :disabled="enviando" @click="enviar">
          {{ estado === "RECHAZADO" ? "Volver a postularme" : "Enviar postulación" }}
        </BotonMarca>
      </div>
    </div>

    <Aviso v-model="snack.abierto" :error="snack.error" timeout="2800">{{ snack.texto }}</Aviso>
  </div>
</template>

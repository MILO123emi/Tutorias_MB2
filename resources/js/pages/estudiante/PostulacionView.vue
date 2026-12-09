<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { computed, onMounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";

const props = defineProps({ materias: Object, postulacion: Object, nombreCarrera: String });
const materiasCarrera = computed(() => props.materias?.data ?? []);
const postulacion = computed(() => props.postulacion?.data ?? null);
const MI_CARRERA = props.nombreCarrera || "su carrera";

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
  if (!seleccionadas.value.length) e.materias = "Elija al menos una materia.";
  else if (seleccionadas.value.length > LIMITES.materias)
    e.materias = `Puede elegir hasta ${LIMITES.materias} materias.`;
  if (enlace.value.trim() && !urlValida(enlace.value.trim()))
    e.enlace = "Escriba un enlace válido (https://…).";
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
          texto: errors.general || "Revise los datos de la postulación.",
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
    texto: "Bienestar está revisando su postulación. Le avisaremos cuando haya respuesta.",
  },
  APROBADO: {
    icono: BadgeCheck,
    pill: "pill-verde",
    titulo: "¡Ya es tutor!",
    texto:
      "Su postulación fue aprobada. Publique sus horarios para que los estudiantes puedan reservar.",
  },
  INACTIVO: {
    icono: UserRoundX,
    pill: "pill-gris",
    titulo: "Perfil de tutor inactivo",
    texto: "Su perfil de tutor está inactivo. Comuníquese con Bienestar.",
  },
  RECHAZADO: {
    icono: CircleX,
    pill: "pill-rojo",
    titulo: "Postulación rechazada",
    texto: "Puede corregirla y volver a postularse.",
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
// Al volver con el botón Atrás, Inertia muestra la página guardada en el historial.
// Si estaba en revisión, se pide el estado actual por si ya la aprobaron.
onMounted(() => {
  if (estado.value === "PENDIENTE") router.reload({ only: ["postulacion"] });
});
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import Aviso from "@/components/magnus/Aviso.vue";
import { Hourglass, BadgeCheck, UserRoundX, CircleX } from "@lucide/vue";
import Mascota from "@/components/magnus/Mascota.vue";
import { Checkbox } from "@/components/ui/checkbox";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
import SelectorMaterias from "@/components/magnus/SelectorMaterias.vue";
</script>

<template>
  <div>
    <BandaMarca
      title="Postularme como tutor"
      subtitle="Comparta lo que sabe con su carrera."
      back="/estudiante/mis-tutorias"
      corto
    />

    <div class="contenedor pagina" style="max-width: 900px">
      <div class="mb-6 flex items-center gap-6">
        <Mascota tipo="libros" class="w-28 shrink-0" />
        <div>
          <h2 class="text-xl font-extrabold">Lo que usted sabe puede ayudar a alguien más.</h2>
          <p class="mt-2 text-sm text-muted-foreground">
            Postúlese y comparta sus conocimientos con su comunidad.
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
        <NotaFormulario />
        <div class="info-suave mb-4">
          Puede postularse en materias de su carrera ({{ MI_CARRERA }}) y en clases generales. Bienestar revisa cada
          postulación antes de aprobarla.
        </div>

        <h2 class="titulo-seccion mb-2"><EtiquetaCampo required>Materias que puede enseñar</EtiquetaCampo></h2>
        <SelectorMaterias v-model:seleccionadas="seleccionadas" :lista="materiasCarrera" :máximo="LIMITES.materias" />
        <p v-if="errores.materias" role="alert" class="campo-error mt-2">{{ errores.materias }}</p>

        <h2 class="titulo-seccion mt-6 mb-2">Sobre usted</h2>
        <CampoMarca
          textarea
          v-model="bio"
          label="Presentación (opcional)"
          placeholder="Cuente su experiencia y cómo explica."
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

        <BotonMarca class="mt-6" :cargando="enviando" @click="enviar">
          {{ estado === "RECHAZADO" ? "Volver a postularme" : "Enviar postulación" }}
        </BotonMarca>
      </div>
    </div>

    <Aviso v-model="snack.abierto" :error="snack.error" timeout="2800">{{ snack.texto }}</Aviso>
  </div>
</template>

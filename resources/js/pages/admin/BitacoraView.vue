<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { reactive, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import EstadoPill from "@/components/magnus/EstadoPill.vue";
import ListaAnimada from "@/components/magnus/ListaAnimada.vue";
import CargaLista from "@/components/magnus/CargaLista.vue";
import FiltroLista from "@/components/magnus/FiltroLista.vue";
import ExportarBotones from "@/components/magnus/ExportarBotones.vue";
import { useFiltrosLista } from "@/composables/useFiltrosLista";

// Nombre legible de cada tipo de evento; si llega uno nuevo, se arma desde el código.
const NOMBRES_EVENTO = {
  ADMIN_ACTIVADO: "Administrador activado",
  ADMIN_CREADO: "Administrador creado",
  ADMIN_DESACTIVADO: "Administrador desactivado",
  ASISTENCIA_CONFIRMADA: "Asistencia confirmada",
  CITACION_CREADA: "Citación creada",
  CITACION_ENTERADA: "Citación enterada",
  CUENTA_APROBADA: "Cuenta aprobada",
  CUENTA_DESACTIVADA: "Cuenta desactivada",
  CUENTA_RECHAZADA: "Cuenta rechazada",
  CUENTA_SOLICITADA: "Cuenta solicitada",
  EDICION_PERFIL_APROBADA: "Edición de perfil aprobada",
  EDICION_PERFIL_RECHAZADA: "Edición de perfil rechazada",
  EDICION_PERFIL_SOLICITADA: "Edición de perfil solicitada",
  FOTO_APROBADA: "Foto aprobada",
  FOTO_RECHAZADA: "Foto rechazada",
  INASISTENCIA_REPORTADA: "Inasistencia reportada",
  NO_REALIZADA_REVISADA: "Tutoría no realizada revisada",
  PARAMETRO_ACTUALIZADO: "Parámetro actualizado",
  SUGERENCIA_CREADA: "Envío al buzón",
  SUGERENCIA_EN_REVISION: "Buzón: en revisión",
  SUGERENCIA_RESPONDIDA: "Buzón: respondido",
  TUTORIA_CANCELADA: "Tutoría cancelada",
  TUTORIA_CALIFICADA: "Tutoría calificada",
  TUTORIA_RESERVADA: "Tutoría reservada",
  TUTORIA_SIN_CONFIRMAR: "Tutoría sin confirmar",
  TUTOR_APROBADO: "Tutor aprobado",
  TUTOR_MATERIAS_ACTUALIZADAS: "Materias del tutor actualizadas",
  TUTOR_POSTULADO: "Postulación a tutor",
  TUTOR_RECHAZADO: "Tutor rechazado",
  USUARIO_REACTIVADO: "Usuario reactivado",
  USUARIO_REGISTRADO: "Usuario registrado",
  USUARIO_ROL_CAMBIADO: "Rol de usuario cambiado",
  USUARIO_SUSPENDIDO: "Usuario suspendido",
  VALIDADOR_ACTIVADO: "Validador activado",
  VALIDADOR_CLAVE_RESTABLECIDA: "Contraseña de validador cambiada",
  VALIDADOR_CREADO: "Validador creado",
  VALIDADOR_DESACTIVADO: "Validador desactivado",
};
const nombreEvento = (tipo) => {
  if (NOMBRES_EVENTO[tipo]) return NOMBRES_EVENTO[tipo];
  const texto = tipo.replaceAll("_", " ").toLowerCase();
  return texto.charAt(0).toUpperCase() + texto.slice(1);
};
import EmptyState from "../../components/EmptyState.vue";
import CitarDialog from "../../components/CitarDialog.vue";

const props = defineProps({ eventos: Object, filtros: Object });
const lista = useFiltrosLista({ ordenPorDefecto: "desc" });

const form = reactive({
  pendientes: props.filtros?.pendientes ?? "",
  usuario: props.filtros?.usuario ?? "",
});

// Panel abierto debajo de los chips: "fecha" | "usuario" | null
const panel = ref(form.usuario ? "usuario" : null);
const alternarPanel = (nombre) => (panel.value = panel.value === nombre ? null : nombre);

const filtrar = () =>
  router.get(
    "/admin/bitacora",
    { ...Object.fromEntries(Object.entries(form).filter(([, value]) => value !== "")), ...lista.parametros() },
    { preserveState: true, preserveScroll: true },
  );

const alternarAtencion = () => {
  form.pendientes = form.pendientes === "1" ? "" : "1";
  filtrar();
};

const limpiar = () => {
  form.pendientes = "";
  form.usuario = "";
  lista.desde.value = "";
  lista.hasta.value = "";
  panel.value = null;
  lista.reiniciar();
  filtrar();
};

const fecha = (iso) =>
  new Date(iso).toLocaleString("es-HN", {
    day: "2-digit",
    month: "2-digit",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  });

// Se puede citar a quien hizo la acción si el evento requiere atención y no es la admin.
const puedeCitar = (evento) =>
  evento.requiere_atencion && !evento.revisado && evento.actor && evento.actor.rol !== "ADMIN";

const dialogo = ref(false);
const seleccionado = ref(null);
const abrirCitacion = (evento) => {
  seleccionado.value = evento;
  dialogo.value = true;
};
</script>

<template>
  <div>
    <BandaMarca
      title="Bitácora"
      subtitle="Eventos registrados y pendientes de atención."
      back="/admin"
    />
    <section class="contenedor pagina pt-6">
      <FiltroLista
        :buscar="lista.buscar.value"
        :orden="lista.orden.value"
        etiqueta="Buscar en la bitácora"
        placeholder="Buscar por detalle, evento o usuario"
        :opciones="[{ title: 'Más recientes', value: 'desc' }, { title: 'Más antiguos', value: 'asc' }]"
        @buscar="lista.alEscribir"
        @orden="lista.alOrdenar"
        :desde="lista.desde.value" :hasta="lista.hasta.value" @fechas="lista.alFechas"
      />
      <div class="mb-4 flex justify-end"><ExportarBotones tipo="bitacora" :filtros="filtros" /></div>
      <div class="flex flex-wrap mb-4" style="gap: 8px" role="group" aria-label="Filtros de la bitácora">
        <button
          type="button"
          class="chip"
          :class="{ on: form.pendientes === '1' }"
          :aria-pressed="form.pendientes === '1'"
          @click="alternarAtencion"
        >
          Requiere atención <span v-if="form.pendientes === '1'" aria-hidden="true">✕</span>
        </button>
        <button
          type="button"
          class="chip"
          :class="{ on: panel === 'usuario' || form.usuario }"
          @click="alternarPanel('usuario')"
        >
          Usuario
        </button>
        <button type="button" class="chip" @click="limpiar">Limpiar</button>
      </div>

      <form
        v-if="panel"
        class="tarjeta filtros p-5 mb-6"
        @submit.prevent="filtrar"
      >
      <NotaFormulario />
        <CampoMarca v-model="form.usuario" label="Nombre del usuario" />
        <BotonMarca type="submit" variante="contorno">Aplicar</BotonMarca>
      </form>

      <CargaLista>
        <ListaAnimada tag="section" class="grid gap-4" aria-label="Eventos de bitácora">
          <article
            v-for="(evento, index) in eventos?.data ?? []"
            :data-index="index"
            :key="evento.id"
            class="tarjeta p-5"
            data-enter
          >
            <div class="flex items-center justify-between" style="gap: 8px">
              <p class="text-xs text-muted-foreground">{{ fecha(evento.created_at) }}</p>
              <EstadoPill
                v-if="evento.requiere_atencion"
                :estado="evento.revisado ? 'REVISADO' : 'PENDIENTE'"
              />
            </div>
            <p class="font-bold mt-2">{{ nombreEvento(evento.tipo_evento) }}</p>
            <p v-if="evento.detalle && evento.detalle !== evento.tipo_evento" class="mt-1">{{ evento.detalle }}</p>
            <p class="text-xs text-muted-foreground mt-2">
              {{ evento.actor?.name || "Sistema" }} · {{ evento.entidad || "Sin entidad" }} · #{{
                evento.entidad_id || "—"
              }}
            </p>
            <div v-if="puedeCitar(evento)" class="mt-4">
              <BotonMarca variante="contorno" @click="abrirCitacion(evento)"
                >Citar a {{ evento.actor.name }}</BotonMarca
              >
            </div>
          </article>
        </ListaAnimada>
        <EmptyState v-if="!eventos?.data?.length" mascota="pulgar" texto="No hay eventos con esos filtros." />
        <PaginacionPanel :links="eventos?.meta?.links" />
      </CargaLista>
    </section>

    <CitarDialog
      v-model="dialogo"
      :citado="seleccionado?.actor"
      :tutoria-id="seleccionado?.entidad === 'tutorias' ? seleccionado.entidad_id : undefined"
      :bitacora-id="seleccionado?.id"
    />
  </div>
</template>

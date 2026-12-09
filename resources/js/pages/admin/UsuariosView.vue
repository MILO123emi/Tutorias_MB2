<script setup>
import { computed, onBeforeUnmount, ref } from "vue";
import { router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import EstadoVacio from "@/components/magnus/EstadoVacio.vue";
import ExportarBotones from "@/components/magnus/ExportarBotones.vue";
import GraficaPanel from "@/components/magnus/GraficaPanel.vue";

const props = defineProps({ tutores: Object, estudiantes: Object, filtros: Object });
const tutorAbierto = ref(null);
const detalle = ref({});
const cargando = ref({});
const errorDetalle = ref({});
const filasTutores = computed(() => props.tutores?.data ?? []);
const filasEstudiantes = computed(() => props.estudiantes?.data ?? []);
const buscar = (tipo, value) => router.get("/admin/usuarios", {
  buscar_tutores: tipo === "tutores" ? value : props.filtros?.buscar_tutores,
  buscar_estudiantes: tipo === "estudiantes" ? value : props.filtros?.buscar_estudiantes,
  page_tutores: 1,
  page_estudiantes: 1,
}, { preserveState: true, preserveScroll: true, replace: true });
const cambiarPagina = (tipo, page) => router.get("/admin/usuarios", {
  buscar_tutores: props.filtros?.buscar_tutores,
  buscar_estudiantes: props.filtros?.buscar_estudiantes,
  page_tutores: tipo === "tutores" ? page : props.tutores?.meta?.current_page,
  page_estudiantes: tipo === "estudiantes" ? page : props.estudiantes?.meta?.current_page,
}, { preserveState: true, preserveScroll: true });
const timers = {};
onBeforeUnmount(() => Object.values(timers).forEach(clearTimeout));
function buscarConEspera(tipo, event) {
  clearTimeout(timers[tipo]);
  const value = event.target.value;
  timers[tipo] = setTimeout(() => buscar(tipo, value), 300);
}
async function alternar(tutor) {
  if (tutorAbierto.value === tutor.id) { tutorAbierto.value = null; return; }
  tutorAbierto.value = tutor.id;
  if (detalle.value[tutor.id] || cargando.value[tutor.id]) return;
  await cargarDetalle(tutor.id);
}
async function cargarDetalle(id) {
  cargando.value[id] = true;
  errorDetalle.value[id] = "";
  try {
    const respuesta = await fetch(`/admin/usuarios/${id}/tutorias-completadas`, { headers: { Accept: "application/json", "X-Requested-With": "XMLHttpRequest" } });
    const json = await respuesta.json();
    if (!respuesta.ok) throw new Error(json.message || "No fue posible cargar las tutorías.");
    detalle.value[id] = json.data;
  } catch (error) { errorDetalle.value[id] = error.message || "No fue posible cargar las tutorías."; }
  finally { cargando.value[id] = false; }
}
const fecha = (value) => value ? new Intl.DateTimeFormat("es", { day: "2-digit", month: "2-digit", year: "numeric", timeZone: "UTC" }).format(new Date(`${value}T00:00:00Z`)) : "Sin tutorías completadas";
const iniciales = (name) => name.split(/\s+/).slice(0, 2).map((parte) => parte[0]).join("").toUpperCase();
</script>

<template>
  <div>
    <BandaMarca title="Usuarios" subtitle="Consulte tutores y estudiantes de su campus." />
    <section class="contenedor pagina space-y-8 pt-6">
      <article class="tarjeta space-y-4 p-5">
        <div><h2 class="titulo-seccion">Tutores</h2><p class="text-sm text-muted-foreground">Cada tutoría completada cuenta como una hora.</p></div>
        <label class="sr-only" for="buscar-tutores">Buscar tutores</label>
        <input id="buscar-tutores" class="campo-control" type="search" placeholder="Buscar por nombre o correo" :value="filtros?.buscar_tutores" @input="buscarConEspera('tutores', $event)" />
        <EstadoVacio v-if="!filasTutores.length" mascota="feliz" texto="No se encontraron tutores." />
        <div v-else class="divide-y divide-border">
          <div v-for="tutor in filasTutores" :key="tutor.id" class="py-3">
            <button class="flex w-full items-start gap-3 rounded-lg p-2 text-left hover:bg-muted/50" :aria-expanded="tutorAbierto === tutor.id" @click="alternar(tutor)">
              <img v-if="tutor.foto_url" :src="tutor.foto_url" :alt="`Foto de ${tutor.name}`" class="h-11 w-11 rounded-full object-cover" />
              <span v-else class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-primary/10 font-bold text-primary">{{ iniciales(tutor.name) }}</span>
              <span class="min-w-0 flex-1"><strong class="block break-words">{{ tutor.name }}</strong><span class="block break-all text-sm text-muted-foreground">{{ tutor.email }}</span><span class="block text-sm">{{ tutor.carrera?.nombre ?? "Sin carrera" }}</span>
                <span class="mt-2 inline-flex rounded-full bg-primary/10 px-2 py-1 text-xs font-semibold text-primary">{{ tutor.tutorias_completadas }} completadas</span>
                <span class="mt-2 flex flex-wrap gap-2"><span v-for="materia in tutor.materias" :key="materia.id" class="inline-flex max-w-full flex-wrap items-baseline gap-1 rounded-full border border-input bg-card px-2 py-1 text-xs text-foreground"><small class="text-[10px] text-muted-foreground">{{ materia.codigo }}</small><span class="break-words">{{ materia.nombre }}</span></span></span>
              </span>
            </button>
            <div v-if="tutorAbierto === tutor.id" class="mt-2 rounded-lg bg-muted/40 p-4 text-sm sm:ml-14">
              <p v-if="cargando[tutor.id]">Cargando tutorías…</p>
              <div v-else-if="errorDetalle[tutor.id]" class="space-y-2"><p role="alert">{{ errorDetalle[tutor.id] }}</p><button class="boton-marca btn-contorno" @click="cargarDetalle(tutor.id)">Reintentar</button></div>
              <template v-else-if="detalle[tutor.id]"><p><strong>Tutorías completadas:</strong> {{ detalle[tutor.id].completadas }}</p><p><strong>Horas:</strong> {{ detalle[tutor.id].horas }}</p><p><strong>Última:</strong> {{ fecha(detalle[tutor.id].ultima_completada) }}</p>
                <div class="mt-3"><ExportarBotones tipo="tutor" :usuario-id="tutor.id" :filtros="{}" /></div>
                <div class="mt-4 grid gap-4 xl:grid-cols-2">
                  <GraficaPanel titulo="Completadas por clase" :aria-label="`Tutorías completadas por clase de ${tutor.name}`" tipo="horizontal" :datos="(detalle[tutor.id].por_clase ?? []).map((fila) => ({ nombre: fila.materia.nombre, total: fila.completadas }))" />
                  <GraficaPanel titulo="Completadas por mes · últimos 6 meses" :aria-label="`Tutorías completadas por mes de ${tutor.name}`" tipo="barra" :datos="detalle[tutor.id].por_mes ?? []" />
                  <GraficaPanel titulo="Realizadas, canceladas y rechazadas" :aria-label="`Resultados de tutorías de ${tutor.name}`" tipo="dona" :datos="detalle[tutor.id].por_resultado ?? []">
                    <dl class="flex flex-wrap gap-4"><div v-for="resultado in detalle[tutor.id].por_resultado ?? []" :key="resultado.nombre"><dt class="text-sm text-muted-foreground">{{ resultado.nombre }}</dt><dd class="text-lg font-bold">{{ resultado.total }}</dd></div></dl>
                  </GraficaPanel>
                </div>
                <ul v-if="detalle[tutor.id].por_clase.length" class="mt-3 space-y-1"><li v-for="fila in detalle[tutor.id].por_clase" :key="fila.materia.id">{{ fila.materia.codigo }} · {{ fila.materia.nombre }}: {{ fila.completadas }}</li></ul>
              </template>
            </div>
          </div>
        </div>
        <nav v-if="tutores?.meta?.last_page > 1" class="flex justify-between"><button class="boton-marca btn-contorno" :disabled="tutores.meta.current_page <= 1" @click="cambiarPagina('tutores', tutores.meta.current_page - 1)">Anterior</button><span>{{ tutores.meta.current_page }} / {{ tutores.meta.last_page }}</span><button class="boton-marca btn-contorno" :disabled="tutores.meta.current_page >= tutores.meta.last_page" @click="cambiarPagina('tutores', tutores.meta.current_page + 1)">Siguiente</button></nav>
      </article>
      <article class="tarjeta space-y-4 p-5">
        <h2 class="titulo-seccion">Estudiantes</h2>
        <label class="sr-only" for="buscar-estudiantes">Buscar estudiantes</label>
        <input id="buscar-estudiantes" class="campo-control" type="search" placeholder="Buscar por nombre o correo" :value="filtros?.buscar_estudiantes" @input="buscarConEspera('estudiantes', $event)" />
        <EstadoVacio v-if="!filasEstudiantes.length" mascota="feliz" texto="No se encontraron estudiantes." />
        <div v-else class="divide-y divide-border"><div v-for="estudiante in filasEstudiantes" :key="estudiante.id" class="flex items-center gap-3 py-3"><img v-if="estudiante.foto_url" :src="estudiante.foto_url" :alt="`Foto de ${estudiante.name}`" class="h-11 w-11 rounded-full object-cover" /><span v-else class="grid h-11 w-11 place-items-center rounded-full bg-primary/10 font-bold text-primary">{{ iniciales(estudiante.name) }}</span><div class="min-w-0"><strong class="block break-words">{{ estudiante.name }}</strong><span class="break-all text-sm text-muted-foreground">{{ estudiante.email }}</span><span class="block text-sm">{{ estudiante.carrera?.nombre ?? "Sin carrera" }}</span></div></div></div>
        <nav v-if="estudiantes?.meta?.last_page > 1" class="flex justify-between"><button class="boton-marca btn-contorno" :disabled="estudiantes.meta.current_page <= 1" @click="cambiarPagina('estudiantes', estudiantes.meta.current_page - 1)">Anterior</button><span>{{ estudiantes.meta.current_page }} / {{ estudiantes.meta.last_page }}</span><button class="boton-marca btn-contorno" :disabled="estudiantes.meta.current_page >= estudiantes.meta.last_page" @click="cambiarPagina('estudiantes', estudiantes.meta.current_page + 1)">Siguiente</button></nav>
      </article>
    </section>
  </div>
</template>

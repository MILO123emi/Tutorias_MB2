<script setup>
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { ref, watch } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import { Download, FileUp } from "@lucide/vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import DialogoMarca from "@/components/magnus/DialogoMarca.vue";

// Carga masiva de clases desde un CSV: plantilla, subida y reporte de lo importado.
const emit = defineEmits(["importado"]);
const MAX_BYTES = 1024 * 1024;
const page = usePage();
const abierto = ref(false);
const reporte = ref(null);
const reporteAbierto = ref(false);
const entrada = ref(null);
const errorLocal = ref("");
const form = useForm({ archivo: null });

function elegir(evento) {
  const archivo = evento.target.files?.[0] ?? null;
  errorLocal.value = "";
  form.clearErrors();
  if (archivo && !/\.(csv|txt)$/i.test(archivo.name)) {
    errorLocal.value = "El archivo debe ser un CSV.";
    evento.target.value = "";
    form.archivo = null;
    return;
  }
  if (archivo && archivo.size > MAX_BYTES) {
    errorLocal.value = "El archivo pesa más de 1 MB.";
    evento.target.value = "";
    form.archivo = null;
    return;
  }
  form.archivo = archivo;
}

function enviar() {
  if (!form.archivo) {
    errorLocal.value = "Elija el archivo CSV.";
    return;
  }
  form.post("/admin/catalogo/clases/importar", {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      abierto.value = false;
      form.reset();
      if (entrada.value) entrada.value.value = "";
      emit("importado");
    },
  });
}

// El servidor deja el reporte en la sesión; se muestra al llegar.
watch(
  () => page.props.flash?.importacion,
  (valor) => {
    if (valor) {
      reporte.value = valor;
      reporteAbierto.value = true;
    }
  },
  { immediate: true },
);
</script>

<template>
  <div>
    <BotonMarca variante="contorno" class="inline-flex items-center gap-2" @click="abierto = true">
      <FileUp :size="18" aria-hidden="true" />Importar clases (CSV)
    </BotonMarca>

    <DialogoMarca
      v-model="abierto"
      titulo="Importar clases"
      descripcion="Suba un archivo CSV con las columnas codigo, nombre y carrera_codigo. Deje carrera_codigo vacío para una clase general. Se importan las filas válidas y se le muestra un reporte con las que tengan error."
    >
      <form class="space-y-4" novalidate @submit.prevent="enviar">
      <NotaFormulario />
        <a href="/admin/catalogo/clases/plantilla" class="inline-flex items-center gap-2 text-sm font-bold underline" download>
          <Download :size="16" aria-hidden="true" />Descargar plantilla
        </a>
        <div class="campo">
          <EtiquetaCampo for="archivo-clases" required>Archivo CSV (hasta 1 MB)</EtiquetaCampo>
          <input
            id="archivo-clases"
            ref="entrada"
            type="file"
            accept=".csv,.txt,text/csv"
            required aria-required="true"
            class="campo-control w-full min-w-0"
            :aria-invalid="!!(errorLocal || form.errors.archivo)"
            @change="elegir"
          />
          <p v-if="errorLocal || form.errors.archivo" role="alert" class="campo-error">{{ errorLocal || form.errors.archivo }}</p>
          <p v-else class="text-xs text-muted-foreground">Puede separar con coma o con punto y coma.</p>
        </div>
        <div class="acciones-dialogo">
          <BotonMarca variante="contorno" @click="abierto = false">Cancelar</BotonMarca>
          <BotonMarca type="submit" :cargando="form.processing">{{ form.processing ? "Importando…" : "Importar" }}</BotonMarca>
        </div>
      </form>
    </DialogoMarca>

    <DialogoMarca v-model="reporteAbierto" titulo="Resultado de la importación">
      <div v-if="reporte" class="space-y-3" aria-live="polite">
        <p>
          <strong>{{ reporte.importadas }}</strong>
          {{ reporte.importadas === 1 ? "clase importada" : "clases importadas" }} de {{ reporte.total }}
          {{ reporte.total === 1 ? "fila" : "filas" }}.
        </p>
        <p v-if="!reporte.errores.length" class="info-suave">Todas las filas se importaron sin errores.</p>
        <template v-else>
          <p class="font-semibold">{{ reporte.errores.length }} {{ reporte.errores.length === 1 ? "fila con error" : "filas con error" }}:</p>
          <div class="max-h-64 overflow-auto rounded-xl border">
            <table class="w-full text-left text-sm">
              <thead class="bg-muted/50"><tr><th class="px-3 py-2">Fila</th><th class="px-3 py-2">Código</th><th class="px-3 py-2">Motivo</th></tr></thead>
              <tbody>
                <tr v-for="(e, i) in reporte.errores" :key="i" class="border-t">
                  <td class="px-3 py-2">{{ e.fila }}</td>
                  <td class="px-3 py-2 break-all">{{ e.codigo || "—" }}</td>
                  <td class="px-3 py-2">{{ e.motivo }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </template>
        <div class="acciones-dialogo"><BotonMarca @click="reporteAbierto = false">Cerrar</BotonMarca></div>
      </div>
    </DialogoMarca>
  </div>
</template>

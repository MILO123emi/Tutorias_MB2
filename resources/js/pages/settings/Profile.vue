<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { computed, onBeforeUnmount, ref } from "vue";
import { ImagePlus } from "@lucide/vue";
import { router, useForm, usePage } from "@inertiajs/vue3";
import ProfileController from "@/actions/App/Http/Controllers/Settings/ProfileController";
import DeleteUser from "@/components/DeleteUser.vue";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import { Button } from "@/components/ui/button";

defineOptions({
  layout: {
    breadcrumbs: [{ title: "Configuración del perfil", href: "/settings/profile" }],
  },
});

const page = usePage();
const user = computed(() => page.props.auth.user as any);
const props = defineProps<{
  fotoSolicitud: { estado: string; motivo_rechazo: string | null } | null;
  carreras: { id: number; nombre: string }[];
  campus: { id: number; nombre: string }[];
  ultimaEdicion: { estado: string; motivo_rechazo: string | null; motivo: string } | null;
  edicionPendiente: boolean;
}>();

const phoneForm = useForm({ telefono: user.value.telefono || "" });
const adminForm = useForm({ name: user.value.name, telefono: user.value.telefono || "", campus_id: user.value.campus?.id ?? user.value.campus_id ?? null });
const edicionForm = useForm({
  name: user.value.name || "",
  numero_cuenta: user.value.numero_cuenta || "",
  carrera_id: user.value.carrera_id,
  campus_id: user.value.campus?.id,
  motivo: "",
});
const fotoForm = useForm<{ foto: File | null }>({ foto: null });
const errorGeneral = computed(() => (edicionForm.errors as Record<string, string>).general);
// Zona para elegir o soltar la foto, con vista previa antes de subirla.
const vistaPrevia = ref<string | null>(null);
const arrastrando = ref(false);
const inputFoto = ref<HTMLInputElement | null>(null);
const usarArchivo = (archivo: File | null) => {
  if (vistaPrevia.value) URL.revokeObjectURL(vistaPrevia.value);
  fotoForm.clearErrors();
  fotoForm.foto = archivo;
  vistaPrevia.value = archivo ? URL.createObjectURL(archivo) : null;
};
const limpiarFoto = () => {
  usarArchivo(null);
  if (inputFoto.value) inputFoto.value.value = "";
};
onBeforeUnmount(() => { if (vistaPrevia.value) URL.revokeObjectURL(vistaPrevia.value); });
const subirFoto = () => fotoForm.post("/settings/profile/foto", { forceFormData: true, preserveScroll: true, onSuccess: limpiarFoto });
const quitarFoto = () => router.delete("/settings/profile/foto", { preserveScroll: true });
const elegirFoto = (event: Event) => usarArchivo((event.target as HTMLInputElement).files?.[0] ?? null);
const soltarFoto = (event: DragEvent) => {
  arrastrando.value = false;
  const archivo = event.dataTransfer?.files?.[0];
  if (archivo) usarArchivo(archivo);
};
const tamano = (bytes: number) => `${(bytes / 1024 / 1024).toFixed(1)} MB`;
const guardarTelefono = () => phoneForm.patch(ProfileController.update.url(), { preserveScroll: true });
const guardarAdmin = () => adminForm.patch(ProfileController.update.url(), { preserveScroll: true });
const solicitar = () => edicionForm.post("/perfil/ediciones", { preserveScroll: true, onSuccess: () => edicionForm.reset("motivo") });
const campusNombre = computed(() => user.value.campus?.nombre || "Sin campus");
const carreraNombre = computed(() => user.value.carrera?.nombre || props.carreras.find((c) => c.id === user.value.carrera_id)?.nombre || "Sin carrera");
</script>

<template>
  <div class="space-y-6">
    <section v-if="user.rol !== 'VALIDADOR'" class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Foto de perfil" description="Imagen jpg, png o webp de hasta 4 MB." />
      <p v-if="user.rol !== 'ADMIN' && props.fotoSolicitud?.estado === 'PENDIENTE'" role="status">Su foto está en revisión.</p>
      <p v-if="user.rol !== 'ADMIN' && props.fotoSolicitud?.estado === 'RECHAZADA'" role="alert">La foto fue rechazada: {{ props.fotoSolicitud.motivo_rechazo }}</p>
      <form class="flex flex-col gap-4 sm:flex-row sm:items-center" @submit.prevent="subirFoto">
      <NotaFormulario />
        <figure class="flex shrink-0 flex-col items-center gap-1">
          <img v-if="vistaPrevia || user.foto_url" :src="vistaPrevia || String(user.foto_url)" :alt="vistaPrevia ? 'Vista previa de la foto nueva' : 'Foto de perfil actual'" class="h-24 w-24 rounded-full border object-cover" />
          <span v-else class="flex h-24 w-24 items-center justify-center rounded-full border border-dashed text-muted-foreground" aria-hidden="true"><ImagePlus :size="28" /></span>
          <figcaption class="text-xs text-muted-foreground">{{ vistaPrevia ? 'Foto nueva' : 'Foto actual' }}</figcaption>
        </figure>
        <label
          class="zona-foto"
          :class="{ activa: arrastrando }"
          @dragover.prevent="arrastrando = true"
          @dragleave.prevent="arrastrando = false"
          @drop.prevent="soltarFoto"
        >
          <input ref="inputFoto" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="elegirFoto" />
          <ImagePlus :size="28" class="text-primary" aria-hidden="true" />
          <span v-if="fotoForm.foto" class="min-w-0 max-w-full truncate text-sm font-bold">{{ fotoForm.foto.name }} · {{ tamano(fotoForm.foto.size) }}</span>
          <span v-else class="text-sm font-bold">Haga clic para elegir una foto o arrástrela aquí</span>
          <span class="text-xs text-muted-foreground">JPG, PNG o WEBP · máximo 4 MB</span>
        </label>
      </form>
      <div class="flex flex-wrap gap-3">
        <Button type="button" :disabled="!fotoForm.foto || fotoForm.processing" @click="subirFoto">{{ fotoForm.processing ? 'Subiendo…' : user.rol === 'ADMIN' ? 'Guardar foto' : 'Enviar foto a revisión' }}</Button>
        <Button v-if="fotoForm.foto" type="button" variant="outline" @click="limpiarFoto">Cancelar</Button>
        <Button v-if="user.rol === 'ADMIN' && user.foto_url && !fotoForm.foto" type="button" variant="destructive" @click="quitarFoto">Quitar foto</Button>
      </div>
      <p v-if="user.rol !== 'ADMIN'" class="text-xs text-muted-foreground">Un validador revisa la foto antes de mostrarla.</p>
      <InputError :message="fotoForm.errors.foto" />
    </section>

    <section class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Perfil" description="Su correo electrónico no se puede cambiar." />
      <dl class="grid gap-3 sm:grid-cols-2 [&>div]:min-w-0 [&_dd]:break-words">
        <div><dt class="text-sm font-semibold">Correo electrónico</dt><dd>{{ user.email }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Nombre</dt><dd>{{ user.name }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Número de cuenta</dt><dd>{{ user.numero_cuenta || 'Sin número' }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Carrera</dt><dd>{{ carreraNombre }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Campus</dt><dd>{{ campusNombre }}</dd></div>
      </dl>

      <form v-if="user.rol === 'ADMIN'" class="space-y-4" @submit.prevent="guardarAdmin">
      <NotaFormulario />
        <CampoMarca v-model="adminForm.name" label="Nombre completo" required maxlength="255" :error-messages="adminForm.errors.name" />
        <CampoMarca required v-model="adminForm.telefono" label="Teléfono" inputmode="numeric" maxlength="9" hint="8 dígitos, por ejemplo 9988-7766" :error-messages="adminForm.errors.telefono" />
        <SelectMarca required v-model="adminForm.campus_id" label="Campus" :items="props.campus" item-title="nombre" item-value="id" :error-messages="adminForm.errors.campus_id" />
        <BotonMarca type="submit" :cargando="adminForm.processing">Guardar cambios</BotonMarca>
      </form>
      <form v-else-if="user.rol === 'ESTUDIANTE'" class="space-y-4" @submit.prevent="guardarTelefono">
      <NotaFormulario />
        <CampoMarca required v-model="phoneForm.telefono" label="Teléfono" inputmode="numeric" maxlength="9" hint="8 dígitos, por ejemplo 9988-7766" :error-messages="phoneForm.errors.telefono" />
        <BotonMarca type="submit" :cargando="phoneForm.processing">Guardar teléfono</BotonMarca>
      </form>
    </section>

    <section v-if="user.rol === 'ESTUDIANTE'" class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Ediciones de perfil" description="Nombre, número de cuenta, carrera y campus requieren aprobación." />
      <p v-if="props.ultimaEdicion?.estado === 'PENDIENTE'" role="status" class="info-suave">Su solicitud está pendiente. Un administrador la revisará.</p>
      <div v-else-if="props.ultimaEdicion?.estado === 'RECHAZADA'" class="info-suave">
        <p>Su última solicitud fue rechazada.</p>
        <p v-if="props.ultimaEdicion.motivo_rechazo">Motivo: {{ props.ultimaEdicion.motivo_rechazo }}</p>
      </div>
      <p v-else-if="props.ultimaEdicion?.estado === 'APROBADA'" role="status">Su última solicitud fue aprobada.</p>
      <form class="space-y-4" @submit.prevent="solicitar">
      <NotaFormulario />
        <div class="grid gap-4 sm:grid-cols-2">
          <CampoMarca required v-model="edicionForm.name" label="Nombre completo" maxlength="255" :error-messages="edicionForm.errors.name" />
          <CampoMarca required v-model="edicionForm.numero_cuenta" label="Número de cuenta" inputmode="numeric" maxlength="13" :error-messages="edicionForm.errors.numero_cuenta" />
          <SelectMarca required v-model="edicionForm.carrera_id" label="Carrera" :items="props.carreras" item-title="nombre" item-value="id" :error-messages="edicionForm.errors.carrera_id" />
          <SelectMarca required v-model="edicionForm.campus_id" label="Campus" :items="props.campus" item-title="nombre" item-value="id" :error-messages="edicionForm.errors.campus_id" />
        </div>
        <CampoMarca v-model="edicionForm.motivo" textarea label="Motivo" rows="3" minlength="10" maxlength="500" required :error-messages="edicionForm.errors.motivo" hint="Escriba entre 10 y 500 caracteres." />
        <p v-if="errorGeneral" role="alert" class="campo-error">{{ errorGeneral }}</p>
        <p class="text-sm text-muted-foreground">Un administrador revisará su solicitud.</p>
        <BotonMarca type="submit" :cargando="edicionForm.processing" :disabled="props.edicionPendiente || undefined">Solicitar cambio</BotonMarca>
      </form>
    </section>

    <DeleteUser v-if="user.rol === 'ADMIN'" />
  </div>
</template>

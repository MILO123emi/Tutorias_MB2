<script setup lang="ts">
import { computed } from "vue";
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
const adminForm = useForm({ name: user.value.name, telefono: user.value.telefono || "" });
const edicionForm = useForm({
  name: user.value.name || "",
  numero_cuenta: user.value.numero_cuenta || "",
  carrera_id: user.value.carrera_id,
  campus_id: user.value.campus?.id,
  motivo: "",
});
const fotoForm = useForm<{ foto: File | null }>({ foto: null });
const errorGeneral = computed(() => (edicionForm.errors as Record<string, string>).general);
const subirFoto = () => fotoForm.post("/settings/profile/foto", { forceFormData: true, preserveScroll: true, onSuccess: () => fotoForm.reset() });
const quitarFoto = () => router.delete("/settings/profile/foto", { preserveScroll: true });
const elegirFoto = (event: Event) => { fotoForm.foto = (event.target as HTMLInputElement).files?.[0] ?? null; };
const guardarTelefono = () => phoneForm.patch(ProfileController.update.url(), { preserveScroll: true });
const guardarAdmin = () => adminForm.patch(ProfileController.update.url(), { preserveScroll: true });
const solicitar = () => edicionForm.post("/perfil/ediciones", { preserveScroll: true, onSuccess: () => edicionForm.reset("motivo") });
const campusNombre = computed(() => user.value.campus?.nombre || "Sin campus");
const carreraNombre = computed(() => user.value.carrera?.nombre || props.carreras.find((c) => c.id === user.value.carrera_id)?.nombre || "Sin carrera");
</script>

<template>
  <div class="space-y-6">
    <section v-if="user.rol !== 'VALIDADOR'" class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Foto" description="Subí una imagen jpg, png o webp de hasta 4 MB." />
      <img v-if="user.foto_url" :src="String(user.foto_url)" alt="Foto de perfil actual" class="h-24 w-24 rounded-full object-cover" />
      <p v-if="user.rol !== 'ADMIN' && props.fotoSolicitud?.estado === 'PENDIENTE'" role="status">Tu foto está en revisión.</p>
      <p v-if="user.rol !== 'ADMIN' && props.fotoSolicitud?.estado === 'RECHAZADA'" role="alert">La foto fue rechazada: {{ props.fotoSolicitud.motivo_rechazo }}</p>
      <form class="flex flex-wrap items-center gap-3" @submit.prevent="subirFoto">
        <input type="file" accept="image/jpeg,image/png,image/webp" required aria-label="Elegir foto de perfil" class="w-full min-w-0 max-w-full text-sm sm:w-auto sm:flex-1" @change="elegirFoto" />
        <Button type="submit" :disabled="fotoForm.processing">{{ user.rol === 'ADMIN' && user.foto_url ? 'Cambiar' : 'Subir' }}</Button>
        <Button v-if="user.rol === 'ADMIN' && user.foto_url" type="button" variant="destructive" @click="quitarFoto">Quitar</Button>
      </form>
      <InputError :message="fotoForm.errors.foto" />
    </section>

    <section class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Perfil" description="Tu correo electrónico no se puede cambiar." />
      <dl class="grid gap-3 sm:grid-cols-2">
        <div><dt class="text-sm font-semibold">Correo electrónico</dt><dd>{{ user.email }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Nombre</dt><dd>{{ user.name }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Número de cuenta</dt><dd>{{ user.numero_cuenta || 'Sin número' }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Carrera</dt><dd>{{ carreraNombre }}</dd></div>
        <div v-if="user.rol !== 'ADMIN'"><dt class="text-sm font-semibold">Campus</dt><dd>{{ campusNombre }}</dd></div>
      </dl>

      <form v-if="user.rol === 'ADMIN'" class="space-y-4" @submit.prevent="guardarAdmin">
        <CampoMarca v-model="adminForm.name" label="Nombre" required maxlength="255" :error-messages="adminForm.errors.name" />
        <CampoMarca v-model="adminForm.telefono" label="Teléfono" inputmode="numeric" maxlength="8" :error-messages="adminForm.errors.telefono" />
        <BotonMarca type="submit" :disabled="adminForm.processing">Guardar cambios</BotonMarca>
      </form>
      <form v-else-if="user.rol === 'ESTUDIANTE'" class="space-y-4" @submit.prevent="guardarTelefono">
        <CampoMarca v-model="phoneForm.telefono" label="Teléfono" inputmode="numeric" maxlength="8" :error-messages="phoneForm.errors.telefono" />
        <BotonMarca type="submit" :disabled="phoneForm.processing">Guardar teléfono</BotonMarca>
      </form>
    </section>

    <section v-if="user.rol === 'ESTUDIANTE'" class="space-y-4 rounded-xl border p-5">
      <Heading variant="small" title="Ediciones de perfil" description="Nombre, número de cuenta, carrera y campus requieren aprobación." />
      <p v-if="props.ultimaEdicion?.estado === 'PENDIENTE'" role="status" class="info-suave">Tu solicitud está pendiente. Un administrador revisa tu solicitud.</p>
      <div v-else-if="props.ultimaEdicion?.estado === 'RECHAZADA'" class="info-suave">
        <p>Tu última solicitud fue rechazada.</p>
        <p v-if="props.ultimaEdicion.motivo_rechazo">Motivo: {{ props.ultimaEdicion.motivo_rechazo }}</p>
      </div>
      <p v-else-if="props.ultimaEdicion?.estado === 'APROBADA'" role="status">Tu última solicitud fue aprobada.</p>
      <form class="space-y-4" @submit.prevent="solicitar">
        <div class="grid gap-4 sm:grid-cols-2">
          <CampoMarca v-model="edicionForm.name" label="Nombre" maxlength="255" :error-messages="edicionForm.errors.name" />
          <CampoMarca v-model="edicionForm.numero_cuenta" label="Número de cuenta" inputmode="numeric" maxlength="13" :error-messages="edicionForm.errors.numero_cuenta" />
          <SelectMarca v-model="edicionForm.carrera_id" label="Carrera" :items="props.carreras" item-title="nombre" item-value="id" :error-messages="edicionForm.errors.carrera_id" />
          <SelectMarca v-model="edicionForm.campus_id" label="Campus" :items="props.campus" item-title="nombre" item-value="id" :error-messages="edicionForm.errors.campus_id" />
        </div>
        <CampoMarca v-model="edicionForm.motivo" textarea label="Motivo" rows="3" minlength="10" maxlength="500" required :error-messages="edicionForm.errors.motivo" hint="Escribí entre 10 y 500 caracteres." />
        <p v-if="errorGeneral" role="alert" class="campo-error">{{ errorGeneral }}</p>
        <p class="text-sm text-muted-foreground">Un administrador revisa tu solicitud.</p>
        <BotonMarca type="submit" :disabled="props.edicionPendiente || edicionForm.processing">Solicitar cambio</BotonMarca>
      </form>
    </section>

    <DeleteUser v-if="user.rol === 'ADMIN' && !user.es_admin_principal" />
  </div>
</template>

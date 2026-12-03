<script setup lang="ts">
import { Form, Head, useForm, usePage, router } from "@inertiajs/vue3";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import ProfileController from "@/actions/App/Http/Controllers/Settings/ProfileController";
import DeleteUser from "@/components/DeleteUser.vue";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { edit } from "@/routes/profile";
import { send } from "@/routes/verification";

defineOptions({
  layout: {
    breadcrumbs: [
      {
        title: "Configuración del perfil",
        href: edit(),
      },
    ],
  },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const props = defineProps<{ fotoSolicitud: { estado: string; motivo_rechazo: string | null } | null }>();
const fotoForm = useForm<{ foto: File | null }>({ foto: null });
const subirFoto = () => fotoForm.post("/settings/profile/foto", { forceFormData: true, preserveScroll: true, onSuccess: () => fotoForm.reset() });
const quitarFoto = () => router.delete("/settings/profile/foto", { preserveScroll: true });
const elegirFoto = (event: Event) => { fotoForm.foto = (event.target as HTMLInputElement).files?.[0] ?? null; };
</script>

<template>
  <div>
    <Head title="Configuración del perfil" />

    <h1 class="sr-only">Configuración del perfil</h1>

    <div class="flex flex-col space-y-6">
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
      <Heading
        variant="small"
        title="Perfil"
        description="Actualizá tu nombre y correo electrónico."
      />

      <Form
        v-bind="ProfileController.update.form()"
        class="space-y-6"
        v-slot="{ errors, processing }"
      >
        <div class="grid gap-2">
          <Label for="name">Nombre</Label>
          <Input
            id="name"
            class="mt-1 block w-full"
            name="name"
            :default-value="user.name"
            required
            autocomplete="name"
            placeholder="Nombre completo"
          />
          <InputError class="mt-2" :message="errors.name" />
        </div>

        <div class="grid gap-2">
          <Label for="email">Correo electrónico</Label>
          <Input
            id="email"
            type="email"
            class="mt-1 block w-full"
            name="email"
            :default-value="user.email"
            required
            autocomplete="username"
            placeholder="Correo electrónico"
          />
          <InputError class="mt-2" :message="errors.email" />
        </div>

        <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
          <p class="-mt-4 text-sm text-muted-foreground">
            Tu correo todavía no está verificado.
            <Link
              :href="send()"
              as="button"
              class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
            >
              Reenviar el correo de verificación.
            </Link>
          </p>

          <div
            v-if="page.props.status === 'verification-link-sent'"
            class="mt-2 text-sm font-medium text-green-600"
          >
            Te enviamos un nuevo enlace de verificación.
          </div>
        </div>

        <div class="flex items-center gap-4">
          <Button :disabled="processing" data-test="update-profile-button">Guardar cambios</Button>
        </div>
      </Form>
    </div>

    <DeleteUser />
  </div>
</template>

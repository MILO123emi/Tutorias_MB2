<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form, Head } from "@inertiajs/vue3";
import SecurityController from "@/actions/App/Http/Controllers/Settings/SecurityController";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import { Button } from "@/components/ui/button";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { edit } from "@/routes/security";

// oxfmt-ignore
type Props = {
    passwordRules: string;
};

const props = defineProps<Props>();

defineOptions({
  layout: {
    breadcrumbs: [
      {
        title: "Seguridad",
        href: edit(),
      },
    ],
  },
});
</script>

<template>
  <div>
    <Head title="Seguridad" />

    <h1 class="sr-only">Seguridad</h1>

    <div class="space-y-6">
      <Heading
        variant="small"
        title="Cambiar contraseña"
        description="Use una contraseña larga y única para proteger su cuenta."
      />

      <Form
        v-bind="SecurityController.update.form()"
        :options="{
          preserveScroll: true,
        }"
        reset-on-success
        :reset-on-error="['password', 'password_confirmation', 'current_password']"
        class="space-y-6"
        v-slot="{ errors, processing }"
      >
      <NotaFormulario />
        <div class="grid gap-2">
          <EtiquetaCampo for="current_password" required>Contraseña actual</EtiquetaCampo>
          <PasswordInput aria-required="true" required
            id="current_password"
            name="current_password"
            class="mt-1 block w-full"
            autocomplete="current-password"
            placeholder="Contraseña actual"
          />
          <InputError :message="errors.current_password" />
        </div>

        <div class="grid gap-2">
          <EtiquetaCampo for="password" required>Nueva contraseña</EtiquetaCampo>
          <PasswordInput aria-required="true" required
            id="password"
            name="password"
            class="mt-1 block w-full"
            autocomplete="new-password"
            placeholder="Nueva contraseña"
            :passwordrules="props.passwordRules"
          />
          <InputError :message="errors.password" />
        </div>

        <div class="grid gap-2">
          <EtiquetaCampo for="password_confirmation" required>Confirmar contraseña</EtiquetaCampo>
          <PasswordInput aria-required="true" required
            id="password_confirmation"
            name="password_confirmation"
            class="mt-1 block w-full"
            autocomplete="new-password"
            placeholder="Confirmar contraseña"
            :passwordrules="props.passwordRules"
          />
          <InputError :message="errors.password_confirmation" />
        </div>

        <div class="flex items-center gap-4">
          <Button :disabled="processing" data-test="update-password-button">
            Guardar cambios
          </Button>
        </div>
      </Form>
    </div>
  </div>
</template>

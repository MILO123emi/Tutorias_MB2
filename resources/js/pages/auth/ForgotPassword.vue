<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form, Head } from "@inertiajs/vue3";
import InputError from "@/components/InputError.vue";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { Spinner } from "@/components/ui/spinner";
import { login } from "@/routes";
import { email } from "@/routes/password";

defineOptions({
  layout: {
    title: "Recuperar contraseña",
    description: "Le enviaremos un enlace para recuperar su acceso.",
  },
});

defineProps<{
  status?: string;
}>();
</script>

<template>
  <div class="auth-fields">
    <Head title="Recuperar contraseña" />

    <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
      {{ status }}
    </div>

    <div class="space-y-6">
      <Form v-bind="email.form()" v-slot="{ errors, processing }">
      <NotaFormulario />
        <div class="grid gap-2">
          <EtiquetaCampo for="email" required>Correo electrónico</EtiquetaCampo>
          <Input aria-required="true" required
            id="email"
            type="email"
            name="email"
            autocomplete="off"
            v-focus
            placeholder="nombre.apellido@unicah.edu"
          />
          <InputError :message="errors.email" />
        </div>

        <div class="my-6 flex items-center justify-start">
          <Button
            class="w-full"
            :disabled="processing"
            data-test="email-password-reset-link-button"
          >
            <Spinner v-if="processing" />
            Enviar enlace de recuperación
          </Button>
        </div>
      </Form>

      <div class="space-x-1 text-center text-sm text-muted-foreground">
        <span>Volver a</span>
        <TextLink :href="login()">iniciar sesión</TextLink>
      </div>
    </div>
  </div>
</template>

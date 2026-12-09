<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form, Head } from "@inertiajs/vue3";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import { Button } from "@/components/ui/button";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { Spinner } from "@/components/ui/spinner";
import { store } from "@/routes/password/confirm";

defineOptions({
  layout: {
    title: "Confirmar contraseña",
    description: "Confirme su contraseña para continuar con esta acción.",
  },
});
</script>

<template>
  <div class="auth-fields">
    <Head title="Confirmar contraseña" />

    <Form v-bind="store.form()" reset-on-success v-slot="{ errors, processing }">
      <NotaFormulario />
      <div class="space-y-6">
        <div class="grid gap-2">
          <EtiquetaCampo for="password" required>Contraseña</EtiquetaCampo>
          <PasswordInput aria-required="true"
            id="password"
            name="password"
            class="mt-1 block w-full"
            required
            autocomplete="current-password"
            autofocus
          />

          <InputError :message="errors.password" />
        </div>

        <div class="flex items-center">
          <Button class="w-full" :disabled="processing" data-test="confirm-password-button">
            <Spinner v-if="processing" />
            Confirmar contraseña
          </Button>
        </div>
      </div>
    </Form>
  </div>
</template>

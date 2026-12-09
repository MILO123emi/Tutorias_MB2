<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form, Head } from "@inertiajs/vue3";
import { ref } from "vue";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { Spinner } from "@/components/ui/spinner";
import { update } from "@/routes/password";

defineOptions({
  layout: {
    title: "Restablecer contraseña",
    description: "Elija una contraseña nueva para su cuenta.",
  },
});

const props = defineProps<{
  token: string;
  email: string;
  passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
  <div class="auth-fields">
    <Head title="Restablecer contraseña" />

    <Form
      v-bind="update.form()"
      :transform="(data) => ({ ...data, token, email })"
      :reset-on-success="['password', 'password_confirmation']"
      v-slot="{ errors, processing }"
    >
      <NotaFormulario />
      <div class="grid gap-5">
        <div class="grid gap-2">
          <EtiquetaCampo for="email" required>Correo electrónico</EtiquetaCampo>
          <Input aria-required="true" required
            id="email"
            type="email"
            name="email"
            autocomplete="email"
            v-model="inputEmail"
            class="mt-1 block w-full"
            readonly
          />
          <InputError :message="errors.email" class="mt-2" />
        </div>

        <div class="grid gap-2">
          <EtiquetaCampo for="password" required>Contraseña</EtiquetaCampo>
          <PasswordInput aria-required="true" required
            id="password"
            name="password"
            autocomplete="new-password"
            class="mt-1 block w-full"
            autofocus
            placeholder="Contraseña"
            :passwordrules="passwordRules"
          />
          <InputError :message="errors.password" />
        </div>

        <div class="grid gap-2">
          <EtiquetaCampo for="password_confirmation" required> Confirmar contraseña </EtiquetaCampo>
          <PasswordInput aria-required="true" required
            id="password_confirmation"
            name="password_confirmation"
            autocomplete="new-password"
            class="mt-1 block w-full"
            placeholder="Confirmar contraseña"
            :passwordrules="passwordRules"
          />
          <InputError :message="errors.password_confirmation" />
        </div>

        <Button
          type="submit"
          class="mt-4 w-full"
          :disabled="processing"
          data-test="reset-password-button"
        >
          <Spinner v-if="processing" />
          Restablecer contraseña
        </Button>
      </div>
    </Form>
  </div>
</template>

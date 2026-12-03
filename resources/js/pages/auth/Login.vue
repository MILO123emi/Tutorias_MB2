<script setup lang="ts">
import { Form, Head } from "@inertiajs/vue3";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { store } from "@/routes/login";
import { request } from "@/routes/password";

defineOptions({
  layout: {
    title: "Bienvenido de nuevo",
    description: "Ingrese con su correo y contraseña para continuar.",
  },
});

defineProps<{
  status?: string;
  canResetPassword: boolean;
}>();
</script>

<template>
  <div class="auth-fields">
    <Head title="Iniciar sesión" />

    <div v-if="status" class="mb-4 text-center text-sm font-medium text-green-600">
      {{ status }}
    </div>

    <Form
      v-bind="store.form()"
      :reset-on-success="['password']"
      v-slot="{ errors, processing }"
      class="flex flex-col gap-6"
    >
      <div class="grid gap-5">
        <div class="grid gap-2">
          <Label for="email">Correo electrónico</Label>
          <Input
            id="email"
            type="email"
            name="email"
            required
            v-focus
            autocomplete="email"
            placeholder="nombre.apellido@unicah.edu"
          />
          <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
          <div class="flex items-center justify-between">
            <Label for="password">Contraseña</Label>
            <TextLink v-if="canResetPassword" :href="request()" class="text-sm">
              ¿Olvidó su contraseña?
            </TextLink>
          </div>
          <PasswordInput
            id="password"
            name="password"
            required
            autocomplete="current-password"
            placeholder="Contraseña"
          />
          <InputError :message="errors.password" />
        </div>

        <div class="flex items-center justify-between">
          <Label for="remember" class="flex items-center space-x-3">
            <Checkbox id="remember" name="remember" />
            <span>Recordarme</span>
          </Label>
        </div>

        <Button type="submit" class="mt-4 w-full" :disabled="processing" data-test="login-button">
          <Spinner v-if="processing" />
          Iniciar sesión
        </Button>
      </div>

      <div class="text-center text-sm text-muted-foreground">
        ¿No tiene una cuenta?
        <TextLink href="/registro">Crear cuenta</TextLink>
      </div>
    </Form>
  </div>
</template>

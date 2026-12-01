<script setup lang="ts">
import { Form, Head } from "@inertiajs/vue3";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { logout } from "@/routes";
import { send } from "@/routes/verification";

defineOptions({
  layout: {
    title: "Verificá tu correo",
    description: "Abrí el enlace que enviamos a tu correo para verificar tu cuenta.",
  },
});

defineProps<{
  status?: string;
}>();
</script>

<template>
  <div class="auth-fields">
    <Head title="Verificá tu correo" />

    <div
      v-if="status === 'verification-link-sent'"
      class="mb-4 text-center text-sm font-medium text-green-600"
    >
      Te enviamos un nuevo enlace de verificación al correo de tu registro.
    </div>

    <Form v-bind="send.form()" class="space-y-6 text-center" v-slot="{ processing }">
      <Button :disabled="processing" variant="secondary">
        <Spinner v-if="processing" />
        Reenviar correo de verificación
      </Button>

      <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
        Cerrar sesión
      </TextLink>
    </Form>
  </div>
</template>

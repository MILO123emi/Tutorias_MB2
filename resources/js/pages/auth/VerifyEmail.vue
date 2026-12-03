<script setup lang="ts">
import { Form, Head } from "@inertiajs/vue3";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { logout } from "@/routes";
import { send } from "@/routes/verification";

defineOptions({
  layout: {
    title: "Verifique su correo",
    description: "Abra el enlace que enviamos a su correo para verificar su cuenta.",
  },
});

defineProps<{
  status?: string;
}>();
</script>

<template>
  <div class="auth-fields">
    <Head title="Verifique su correo" />

    <div
      v-if="status === 'verification-link-sent'"
      class="mb-4 text-center text-sm font-medium text-green-600"
    >
      Le enviamos un nuevo enlace de verificación al correo de su registro.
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

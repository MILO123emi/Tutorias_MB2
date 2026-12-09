<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form, Head } from "@inertiajs/vue3";
import InputError from "@/components/InputError.vue";
import TextLink from "@/components/TextLink.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";
import { Spinner } from "@/components/ui/spinner";

defineOptions({
  layout: {
    title: "Crear una cuenta",
    description: "Ingrese su correo institucional para empezar",
  },
});
</script>

<template>
  <div class="auth-fields">
    <Head title="Registro" />

    <Form
      action="/registro/enviar-codigo"
      method="post"
      v-slot="{ errors, processing }"
      class="flex flex-col gap-6"
    >
      <NotaFormulario />
      <div class="grid gap-5">
        <div class="grid gap-2">
          <EtiquetaCampo for="correo" required>Correo electrónico institucional</EtiquetaCampo>
          <Input aria-required="true"
            id="correo"
            type="email"
            name="correo"
            required
            v-focus
            autocomplete="email"
            placeholder="usuario@unicah.edu"
          />
          <InputError :message="errors.correo" />
        </div>

        <Button type="submit" class="mt-2 w-full" :disabled="processing">
          <Spinner v-if="processing" />
          Enviar código
        </Button>
      </div>

      <div class="text-center text-sm text-muted-foreground">
        ¿Ya tiene una cuenta?
        <TextLink href="/login" class="underline underline-offset-4"> Inicie sesión </TextLink>
      </div>
    </Form>
  </div>
</template>

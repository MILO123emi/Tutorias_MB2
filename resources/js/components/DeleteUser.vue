<script setup lang="ts">
import NotaFormulario from "@/components/magnus/NotaFormulario.vue";
import { Form } from "@inertiajs/vue3";
import { useTemplateRef } from "vue";
import ProfileController from "@/actions/App/Http/Controllers/Settings/ProfileController";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import { Button } from "@/components/ui/button";
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from "@/components/ui/dialog";
import EtiquetaCampo from "@/components/magnus/EtiquetaCampo.vue";

const passwordInput = useTemplateRef("passwordInput");
</script>

<template>
  <div>
    <div class="space-y-6">
      <Heading
        variant="small"
        title="Eliminar cuenta"
        description="Su cuenta quedará inactiva. Sus datos se conservan."
      />
      <div
        class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
      >
        <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
          <p class="font-medium">Atención</p>
          <p class="text-sm">Al desactivar su cuenta, se cerrarán sus sesiones.</p>
        </div>
        <Dialog>
          <DialogTrigger as-child>
            <Button variant="destructive" data-test="delete-user-button">Eliminar cuenta</Button>
          </DialogTrigger>
          <DialogContent>
            <Form
              v-bind="ProfileController.destroy.form()"
              reset-on-success
              @error="() => passwordInput?.focus()"
              :options="{
                preserveScroll: true,
              }"
              class="space-y-6"
              v-slot="{ errors, processing, reset, clearErrors }"
            >
      <NotaFormulario />
              <DialogHeader class="space-y-3">
                <DialogTitle>¿Desea eliminar su cuenta?</DialogTitle>
                <DialogDescription>
                  Su cuenta quedará inactiva y no podrá iniciar sesión. Sus datos no se borran:
                  el administrador principal puede activarla de nuevo. Ingrese su contraseña para confirmar.
                </DialogDescription>
              </DialogHeader>

              <div class="grid gap-2">
                <EtiquetaCampo for="password" class="sr-only" required>Contraseña</EtiquetaCampo>
                <PasswordInput aria-required="true" required
                  id="password"
                  name="password"
                  ref="passwordInput"
                  placeholder="Contraseña"
                />
                <InputError :message="errors.password" />
                <InputError :message="errors.cuenta" />
              </div>

              <DialogFooter class="gap-2">
                <DialogClose as-child>
                  <Button
                    variant="secondary"
                    @click="
                      () => {
                        clearErrors();
                        reset();
                      }
                    "
                  >
                    Cancelar
                  </Button>
                </DialogClose>

                <Button
                  type="submit"
                  variant="destructive"
                  :disabled="processing"
                  data-test="confirm-delete-user-button"
                >
                  Eliminar cuenta
                </Button>
              </DialogFooter>
            </Form>
          </DialogContent>
        </Dialog>
      </div>
    </div>
  </div>
</template>

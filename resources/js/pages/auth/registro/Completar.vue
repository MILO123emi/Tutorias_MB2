<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import InputError from "@/components/InputError.vue";
import PasswordInput from "@/components/PasswordInput.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";
import { Spinner } from "@/components/ui/spinner";

interface Carrera {
  id: number;
  nombre: string;
}
interface Campus { id:number; nombre:string; ciudad:string }

defineProps<{
  correo: string;
  carreras: Carrera[];
  campus: Campus[];
}>();

defineOptions({
  layout: {
    title: "Completá tu perfil",
    description: "Últimos datos para crear tu cuenta",
  },
});

const form = useForm({
  name: "",
  carrera_id: "",
  campus_id: "",
  numero_cuenta: "",
  foto: null as File | null,
  telefono: "",
  password: "",
  password_confirmation: "",
});

const enviar = () => {
  form.post("/registro/completar", {
    onFinish: () => form.reset("password", "password_confirmation"),
  });
};
</script>

<template>
  <div class="auth-fields">
    <Head title="Completar registro" />

    <div class="mb-4 text-center text-sm text-muted-foreground">
      {{ correo }}
    </div>

    <form @submit.prevent="enviar" class="flex flex-col gap-6">
      <div class="grid gap-5">
        <div class="grid gap-2"><Label for="campus_id">Campus</Label><select id="campus_id" v-model="form.campus_id" required class="h-10 rounded-md border bg-background px-3"><option value="" disabled>Elegí tu campus</option><option v-for="item in campus" :key="item.id" :value="String(item.id)">{{ item.nombre }} · {{ item.ciudad }}</option></select><InputError :message="form.errors.campus_id" /></div>
        <div class="grid gap-2"><Label for="numero_cuenta">Número de cuenta</Label><Input id="numero_cuenta" v-model="form.numero_cuenta" maxlength="13" inputmode="numeric" required /><InputError :message="form.errors.numero_cuenta" /></div>
        <div class="grid gap-2"><Label for="foto">Foto de perfil</Label><Input id="foto" type="file" accept="image/jpeg,image/png,image/webp" required @input="form.foto = ($event.target as HTMLInputElement).files?.[0] ?? null" /><InputError :message="form.errors.foto" /></div>
        <div class="grid gap-2">
          <Label for="name">Nombre completo</Label>
          <Input
            id="name"
            v-model="form.name"
            type="text"
            required
            v-focus
            autocomplete="name"
            placeholder="Nombre y apellido"
          />
          <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-2">
          <Label for="carrera_id">Carrera</Label>
          <Select v-model="form.carrera_id">
            <SelectTrigger id="carrera_id" class="w-full">
              <SelectValue placeholder="Elegí tu carrera" />
            </SelectTrigger>
            <SelectContent>
              <SelectItem v-for="carrera in carreras" :key="carrera.id" :value="String(carrera.id)">
                {{ carrera.nombre }}
              </SelectItem>
            </SelectContent>
          </Select>
          <InputError :message="form.errors.carrera_id" />
        </div>

        <div class="grid gap-2">
          <Label for="telefono">Teléfono</Label>
          <Input
            id="telefono"
            v-model="form.telefono"
            type="tel"
            required
            autocomplete="tel"
            placeholder="9999-9999"
          />
          <InputError :message="form.errors.telefono" />
        </div>

        <div class="grid gap-2">
          <Label for="password">Contraseña</Label>
          <PasswordInput
            id="password"
            v-model="form.password"
            required
            autocomplete="new-password"
            placeholder="Contraseña"
          />
          <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
          <Label for="password_confirmation">Confirmar contraseña</Label>
          <PasswordInput
            id="password_confirmation"
            v-model="form.password_confirmation"
            required
            autocomplete="new-password"
            placeholder="Repetí la contraseña"
          />
          <InputError :message="form.errors.password_confirmation" />
        </div>

        <Button type="submit" class="mt-2 w-full" :disabled="form.processing">
          <Spinner v-if="form.processing" />
          Crear cuenta
        </Button>
      </div>
    </form>
  </div>
</template>

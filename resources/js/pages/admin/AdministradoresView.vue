<script setup>
import { useForm, usePage, router } from "@inertiajs/vue3";
import BandaMarca from "@/components/magnus/BandaMarca.vue";
import BotonMarca from "@/components/magnus/BotonMarca.vue";
import CampoMarca from "@/components/magnus/CampoMarca.vue";
import SelectMarca from "@/components/magnus/SelectMarca.vue";
import EmptyState from "@/components/EmptyState.vue";
import PaginacionPanel from "@/components/PaginacionPanel.vue";

defineProps({ administradores: Object, campus: Array });
const page = usePage();
function cambiarEstado(persona, activar) { router.visit(`/api/v1/admin/admins/${persona.id}${activar ? '/activar' : ''}`, { method: activar ? 'post' : 'delete', preserveScroll: true, onSuccess: () => router.reload({ only: ['administradores'] }) }); }
function desactivar(persona) { if (window.confirm('Ya no va a poder entrar. Podés activarlo de nuevo.')) cambiarEstado(persona, false); }
const roles = [
  { value: "ADMIN", title: "Administrador" },
];
const form = useForm({ name: "", email: "", password: "", password_confirmation: "", rol: "ADMIN", campus_id: null });
function crear() {
  form.post("/admin/administradores", {
    preserveScroll: true,
    onSuccess: () => form.reset(),
    onError: () => form.reset("password", "password_confirmation"),
  });
}
</script>

<template>
  <BandaMarca title="Administradores" subtitle="Creá cuentas de administración." />
  <section class="contenedor pagina space-y-6 pt-6">
    <p v-if="page.props.errors?.general" role="alert" class="campo-error">{{ page.props.errors.general }}</p>
    <form class="tarjeta space-y-4 p-5" @submit.prevent="crear">
      <h2 class="titulo-seccion">Crear cuenta</h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <CampoMarca v-model="form.name" label="Nombre" required maxlength="255" :error-messages="form.errors.name" />
        <CampoMarca v-model="form.email" label="Correo" type="email" required maxlength="255" :error-messages="form.errors.email" />
        <CampoMarca v-model="form.password" label="Contraseña" type="password" autocomplete="new-password"
          required minlength="8" :error-messages="form.errors.password" />
        <CampoMarca v-model="form.password_confirmation" label="Confirmá la contraseña" type="password"
          autocomplete="new-password" required minlength="8" />
        <SelectMarca v-model="form.rol" label="Rol" :items="roles" :error-messages="form.errors.rol" />
        <SelectMarca v-if="page.props.rol?.es_admin_principal" v-model="form.campus_id" label="Campus (obligatorio)"
          :items="campus" item-title="nombre" item-value="id" :error-messages="form.errors.campus_id" />
      </div>
      <BotonMarca type="submit" :disabled="form.processing">Crear</BotonMarca>
    </form>
    <section v-if="administradores.data.length" class="grilla" aria-label="Administradores">
      <article v-for="persona in administradores.data" :key="persona.id" class="tarjeta min-w-0 break-words p-5">
        <h2 class="titulo-seccion">{{ persona.name }}</h2>
        <p>{{ persona.email }}</p>
        <p>{{ persona.rol === "ADMIN" ? "Administrador" : "Validador" }}</p>
        <p>{{ persona.campus?.nombre || "Todos los campus" }}</p>
        <p>{{ persona.activo ? "Activo" : "Inactivo" }}</p>
        <div v-if="page.props.rol?.es_admin_principal && !persona.es_admin_principal" class="mt-3 flex gap-2">
          <BotonMarca v-if="persona.activo" class="mt-3" variante="peligro" @click="desactivar(persona)">Desactivar</BotonMarca>
          <BotonMarca v-else class="mt-3" variante="contorno" @click="cambiarEstado(persona, true)">Activar</BotonMarca>
        </div>
      </article>
    </section>
    <EmptyState v-else mascota="pulgar" texto="Todavía no hay administradores." />
    <PaginacionPanel :links="administradores.meta?.links" />
  </section>
</template>

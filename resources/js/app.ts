import "../css/app.css";
import { createInertiaApp } from "@inertiajs/vue3";
import { initializeTheme } from "@/composables/useAppearance";
import MagnusLayout from "@/layouts/MagnusLayout.vue";
import AuthLayout from "@/layouts/AuthLayout.vue";
import SettingsLayout from "@/layouts/settings/Layout.vue";
import { initializeFlashToast } from "@/lib/flashToast";

const appName = import.meta.env.VITE_APP_NAME || "Magnus Academy";

void createInertiaApp({
  // Si la página ya se llama como la app (Welcome), no se repite el nombre.
  title: (title) => (title && title !== appName ? `${title} - ${appName}` : appName),
  layout: (name) => {
    switch (true) {
      case name === "Welcome":
      case name === "Ayuda":
        return null;
      case name.startsWith("auth/"):
        return AuthLayout;
      case name.startsWith("settings/"):
        return [MagnusLayout, SettingsLayout];
      case name.startsWith("estudiante/") || name.startsWith("tutor/"):
        return MagnusLayout;
      default:
        return MagnusLayout;
    }
  },
  withApp: (app) => {
    app.directive("focus", {
      mounted: (el: HTMLElement, shouldFocus) => {
        if (shouldFocus.value !== false) {
          el.focus();
        }
      },
    });
  },
  progress: {
    color: "#1240B5",
  },
});

initializeTheme();
initializeFlashToast();

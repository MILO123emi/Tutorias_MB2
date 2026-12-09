import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        toast[data.type](data.message);
    });

    // Cuando una acción falla con un mensaje general, además de verse en la página sale un aviso.
    router.on('error', (event) => {
        const general = (event as CustomEvent).detail?.errors?.general;

        if (typeof general === 'string' && general !== '') {
            toast.error(general);
        }
    });

    // Mensaje de éxito que manda el servidor con back()->with('ok', ...).
    router.on('success', (event) => {
        const ok = (event as CustomEvent).detail?.page?.props?.flash?.ok;

        if (typeof ok === 'string' && ok !== '') {
            toast.success(ok);
        }

        // Aviso: la acción se guardó, pero algo secundario falló (por ejemplo, el correo).
        const aviso = (event as CustomEvent).detail?.page?.props?.flash?.aviso;

        if (typeof aviso === 'string' && aviso !== '') {
            toast.warning(aviso);
        }
    });
}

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

    // Mensaje de éxito que manda el servidor con back()->with('ok', ...).
    router.on('success', (event) => {
        const ok = (event as CustomEvent).detail?.page?.props?.flash?.ok;

        if (typeof ok === 'string' && ok !== '') {
            toast.success(ok);
        }
    });
}

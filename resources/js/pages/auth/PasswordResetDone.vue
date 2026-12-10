<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CircleCheck, LogIn, Smartphone } from 'lucide-vue-next';

import { login } from '@/routes';

defineOptions({
    layout: {
        title: 'Contraseña restablecida',
        description: 'Tu nueva contraseña ya está activa',
    },
});

// panel: cuenta del personal. app: visitante, que solo entra desde la app.
defineProps<{
    destination: 'panel' | 'app';
    appUrl: string;
}>();
</script>

<template>
    <Head title="Contraseña restablecida" />

    <div class="flex flex-col items-center gap-5 text-center">
        <div
            class="flex h-14 w-14 items-center justify-center rounded-full bg-[#f3f8f4] text-[#06733a]"
        >
            <CircleCheck :size="30" :stroke-width="1.8" />
        </div>

        <template v-if="destination === 'panel'">
            <p class="text-sm text-[#244334]">
                Listo. Ya puedes iniciar sesión en el panel con tu nueva
                contraseña. Por seguridad cerramos las sesiones que tenías
                abiertas, también las de la app.
            </p>

            <Link
                :href="login()"
                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-md border-b-2 border-b-[#083a1c] bg-[#06733a] text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#055d30]"
                data-test="go-to-panel"
            >
                <LogIn :size="18" />
                Ir al panel
            </Link>
        </template>

        <template v-else>
            <p class="text-sm text-[#244334]">
                Listo. Regresa a la app e inicia sesión con tu nueva contraseña.
                Por seguridad cerramos las sesiones que tenías abiertas.
            </p>

            <!-- Enlace normal: abre la app por su esquema (zooapp://). Dentro de la
                 app, la pestaña del navegador se cierra sola al seguirlo. -->
            <a
                :href="appUrl"
                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-md border-b-2 border-b-[#083a1c] bg-[#06733a] text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#055d30]"
                data-test="go-to-app"
            >
                <Smartphone :size="18" />
                Volver a la app
            </a>

            <p class="text-xs text-[#668071]">
                Si no estás en tu teléfono, abre la app ahí y ya puedes cerrar
                esta página.
            </p>
        </template>
    </div>
</template>

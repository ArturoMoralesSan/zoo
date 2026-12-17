<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Mail, LockKeyhole } from 'lucide-vue-next';

import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

import { redirect as socialRedirect } from '@/routes/auth/social';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Inicia sesión',
        description: 'Ingresa con tu cuenta de administrador',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    socialError?: string | null;
    socialProviders: {
        key: 'google' | 'apple';
        label: string;
        enabled: boolean;
    }[];
}>();
</script>

<template>
    <Head title="Iniciar sesión" />

    <!-- Mensaje de estado -->
    <div
        v-if="status"
        class="mb-5 rounded-lg border border-[#aec6bb] bg-[#f3f8f4] px-4 py-3 text-center text-sm font-medium text-[#023f1d]"
    >
        {{ status }}
    </div>

    <div
        v-if="socialError"
        class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-center text-sm font-medium text-red-700"
    >
        {{ socialError }}
    </div>

    <PasskeyVerify />

    <!-- Google y Apple: redirección completa, no visita de Inertia -->
    <!-- Sin credenciales en .env el botón sale deshabilitado (ver docs/social-login.md) -->
    <div v-if="socialProviders.length" class="mb-6 grid gap-3">
        <component
            :is="provider.enabled ? 'a' : 'span'"
            v-for="provider in socialProviders"
            :key="provider.key"
            :href="
                provider.enabled ? socialRedirect(provider.key).url : undefined
            "
            :aria-disabled="!provider.enabled || undefined"
            :title="
                provider.enabled
                    ? undefined
                    : `Inicio de sesión con ${provider.label} no configurado`
            "
            :class="[
                'flex h-12 w-full items-center justify-center gap-3 rounded-md border text-sm font-semibold shadow-sm transition-colors focus-visible:ring-2 focus-visible:ring-[#06733a]/30 focus-visible:outline-none',
                provider.key === 'apple'
                    ? 'border-black bg-black text-white hover:bg-[#1f1f1f]'
                    : 'border-[#747775] bg-white text-[#1f1f1f] hover:bg-[#f8faf9]',
                !provider.enabled &&
                    'pointer-events-none cursor-not-allowed opacity-50',
            ]"
        >
            <svg
                v-if="provider.key === 'google'"
                class="h-[18px] w-[18px]"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    fill="#4285F4"
                    d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"
                />
                <path
                    fill="#34A853"
                    d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"
                />
                <path
                    fill="#FBBC05"
                    d="M5.84 14.1a6.6 6.6 0 0 1 0-4.2V7.06H2.18a11 11 0 0 0 0 9.88l3.66-2.84z"
                />
                <path
                    fill="#EA4335"
                    d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15A10.96 10.96 0 0 0 12 1 11 11 0 0 0 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"
                />
            </svg>
            <svg
                v-else
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="currentColor"
                aria-hidden="true"
            >
                <path
                    d="M16.37 12.62c-.02-2.3 1.88-3.4 1.96-3.46-1.07-1.56-2.73-1.77-3.32-1.8-1.41-.14-2.76.83-3.48.83-.72 0-1.82-.81-3-.79-1.54.02-2.96.9-3.76 2.27-1.6 2.78-.41 6.9 1.15 9.15.76 1.1 1.67 2.34 2.86 2.3 1.15-.05 1.58-.74 2.97-.74 1.38 0 1.77.74 2.98.72 1.23-.02 2.01-1.12 2.76-2.23.87-1.28 1.23-2.51 1.25-2.58-.03-.01-2.4-.92-2.37-3.67zM14.1 5.86c.63-.77 1.06-1.83.94-2.89-.91.04-2.02.61-2.67 1.37-.58.67-1.1 1.76-.96 2.8 1.02.08 2.06-.52 2.69-1.28z"
                />
            </svg>
            <span>Continuar con {{ provider.label }}</span>
        </component>

        <div
            class="relative my-1 flex items-center gap-3 text-xs text-[#668b75]"
        >
            <span class="h-px flex-1 bg-[#c8dccf]" />
            <span>o con tu correo</span>
            <span class="h-px flex-1 bg-[#c8dccf]" />
        </div>
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <!-- Correo electrónico -->
            <div class="grid gap-2">
                <Label for="email" class="font-medium text-[#023f1d]">
                    Correo electrónico
                </Label>

                <div class="relative">
                    <Mail
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-[18px] w-[18px] -translate-y-1/2 text-[#668b75]"
                        :stroke-width="1.8"
                    />

                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="correo@ejemplo.com"
                        class="h-12 border-[#aec6bb] bg-white pl-11 text-[#023f1d] placeholder:text-[#8da698] focus-visible:border-[#06733a] focus-visible:ring-[#06733a]/15"
                    />
                </div>

                <InputError :message="errors.email" />
            </div>

            <!-- Contraseña -->
            <div class="grid gap-2">
                <div class="flex items-center justify-between gap-2">
                    <Label for="password" class="font-medium text-[#023f1d]">
                        Contraseña
                    </Label>

                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm font-medium text-[#06733a] hover:text-[#055d30]"
                        :tabindex="5"
                    >
                        ¿Olvidaste tu contraseña?
                    </TextLink>
                </div>

                <div class="relative">
                    <LockKeyhole
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-[18px] w-[18px] -translate-y-1/2 text-[#668b75]"
                        :stroke-width="1.8"
                    />

                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Contraseña"
                        class="h-12 border-[#aec6bb] bg-white pl-11 text-[#023f1d] placeholder:text-[#8da698] focus-visible:border-[#06733a] focus-visible:ring-[#06733a]/15"
                    />
                </div>

                <InputError :message="errors.password" />
            </div>

            <!-- Recordarme -->
            <div class="flex items-center">
                <Label
                    for="remember"
                    class="flex cursor-pointer items-center gap-3 text-sm font-normal text-[#023f1d]"
                >
                    <Checkbox
                        id="remember"
                        name="remember"
                        :tabindex="3"
                        class="border-[#aec6bb] data-[state=checked]:border-[#06733a] data-[state=checked]:bg-[#06733a] data-[state=checked]:text-white"
                    />

                    <span>Recordarme</span>
                </Label>
            </div>

            <!-- Botón de acceso -->
            <Button
                type="submit"
                class="mt-2 h-12 w-full border-b-2 border-b-[#083a1c] bg-[#06733a] text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#055d30] focus-visible:ring-[#06733a]/30"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />

                <span>
                    {{ processing ? 'Ingresando...' : 'Iniciar sesión' }}
                </span>
            </Button>
        </div>
    </Form>
</template>

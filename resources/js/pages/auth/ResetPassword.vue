<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import { KeyRound, LockKeyhole, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { email as sendCode, request, update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Restablecer contraseña',
        description:
            'Escribe el código que te enviamos por correo y tu nueva contraseña',
    },
});

const props = defineProps<{
    email: string;
    status?: string;
    minutes: number;
    passwordRules: string;
}>();

const resending = ref(false);

const resend = () => {
    router.post(
        sendCode().url,
        { email: props.email },
        {
            preserveScroll: true,
            onStart: () => (resending.value = true),
            onFinish: () => (resending.value = false),
        },
    );
};

// Solo dígitos, máximo 6 (al pegar el código del correo con espacios, por ejemplo).
const onCodeInput = (event: Event) => {
    const input = event.target as HTMLInputElement;
    input.value = input.value.replace(/\D/g, '').slice(0, 6);
};
</script>

<template>
    <Head title="Restablecer contraseña" />

    <div
        v-if="status"
        class="mb-5 rounded-lg border border-[#aec6bb] bg-[#f3f8f4] px-4 py-3 text-center text-sm font-medium text-[#06733a]"
    >
        {{ status }}
    </div>

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, email })"
        :reset-on-error="['code']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-5">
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
                        :model-value="email"
                        autocomplete="email"
                        readonly
                        class="h-12 border-[#aec6bb] bg-[#f3f8f4] pl-11 text-[#668071] focus-visible:border-[#aec6bb] focus-visible:ring-0"
                    />
                </div>

                <TextLink
                    :href="request({ query: { email } })"
                    class="text-xs text-[#06733a] hover:text-[#055d30]"
                >
                    ¿No es tu correo? Cámbialo
                </TextLink>

                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="code" class="font-medium text-[#023f1d]">
                    Código de 6 dígitos
                </Label>

                <div class="relative">
                    <KeyRound
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-[18px] w-[18px] -translate-y-1/2 text-[#668b75]"
                        :stroke-width="1.8"
                    />

                    <Input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autofocus
                        required
                        placeholder="000000"
                        class="h-12 border-[#aec6bb] bg-white pl-11 font-mono text-lg tracking-[0.4em] text-[#023f1d] placeholder:text-[#c3d3c9] focus-visible:border-[#06733a] focus-visible:ring-[#06733a]/15"
                        @input="onCodeInput"
                    />
                </div>

                <p class="text-xs text-[#668071]">
                    Caduca en {{ minutes }} minutos.
                    <button
                        type="button"
                        class="font-semibold text-[#06733a] hover:text-[#055d30] disabled:opacity-60"
                        :disabled="resending"
                        @click="resend"
                    >
                        {{ resending ? 'Enviando...' : 'Enviar otro código' }}
                    </button>
                </p>

                <InputError :message="errors.code" />
            </div>

            <div class="grid gap-2">
                <Label for="password" class="font-medium text-[#023f1d]">
                    Nueva contraseña
                </Label>

                <div class="relative">
                    <LockKeyhole
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-[18px] w-[18px] -translate-y-1/2 text-[#668b75]"
                        :stroke-width="1.8"
                    />

                    <PasswordInput
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        placeholder="Nueva contraseña"
                        :passwordrules="passwordRules"
                        class="h-12 border-[#aec6bb] bg-white pl-11 text-[#023f1d] placeholder:text-[#8da698] focus-visible:border-[#06733a] focus-visible:ring-[#06733a]/15"
                    />
                </div>

                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label
                    for="password_confirmation"
                    class="font-medium text-[#023f1d]"
                >
                    Confirmar contraseña
                </Label>

                <div class="relative">
                    <LockKeyhole
                        class="pointer-events-none absolute top-1/2 left-3.5 z-10 h-[18px] w-[18px] -translate-y-1/2 text-[#668b75]"
                        :stroke-width="1.8"
                    />

                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        placeholder="Confirmar contraseña"
                        :passwordrules="passwordRules"
                        class="h-12 border-[#aec6bb] bg-white pl-11 text-[#023f1d] placeholder:text-[#8da698] focus-visible:border-[#06733a] focus-visible:ring-[#06733a]/15"
                    />
                </div>

                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 h-12 w-full border-b-2 border-b-[#083a1c] bg-[#06733a] text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#055d30] focus-visible:ring-[#06733a]/30"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />

                <span>
                    {{
                        processing
                            ? 'Restableciendo...'
                            : 'Restablecer contraseña'
                    }}
                </span>
            </Button>
        </div>
    </Form>
</template>

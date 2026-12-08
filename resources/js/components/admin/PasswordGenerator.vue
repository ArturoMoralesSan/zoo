<script setup lang="ts">
import { Check, Copy, KeyRound, RefreshCw } from 'lucide-vue-next';
import { ref } from 'vue';

import { generatePassword } from '@/lib/passwordGenerator';

// Genera una contraseña segura y la entrega al formulario (contraseña y
// confirmación). Se muestra aquí para copiarla, porque los campos la ocultan.
const emit = defineEmits<{
    generate: [password: string];
}>();

const password = ref('');
const copied = ref(false);
const copyFailed = ref(false);

const generate = () => {
    password.value = generatePassword();
    copied.value = false;
    copyFailed.value = false;
    emit('generate', password.value);
};

const copy = async () => {
    try {
        await navigator.clipboard.writeText(password.value);
        copied.value = true;
        copyFailed.value = false;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        // Sin permiso o fuera de HTTPS: queda visible para copiarla a mano.
        copyFailed.value = true;
    }
};
</script>

<template>
    <div class="space-y-2">
        <button
            type="button"
            class="inline-flex items-center gap-2 rounded-lg border border-[#c8dccf] bg-white px-3 py-2 text-xs font-semibold text-[#187744] transition hover:bg-[#F2F7F4] focus:ring-2 focus:ring-[#187744]/20 focus:outline-none sm:text-[13px]"
            @click="generate"
        >
            <component :is="password ? RefreshCw : KeyRound" class="h-4 w-4" />
            {{ password ? 'Generar otra' : 'Generar contraseña segura' }}
        </button>

        <div
            v-if="password"
            class="flex flex-col gap-2 rounded-lg border border-[#c8dccf] bg-[#F2F7F4] p-3 sm:flex-row sm:items-center"
        >
            <code
                class="flex-1 font-mono text-sm break-all text-[#244334] select-all"
                aria-label="Contraseña generada"
            >
                {{ password }}
            </code>

            <button
                type="button"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#187744] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#126236] focus:ring-2 focus:ring-[#187744]/20 focus:outline-none"
                @click="copy"
            >
                <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" />
                {{ copied ? 'Copiada' : 'Copiar' }}
            </button>
        </div>

        <p v-if="password" class="form-help">
            Ya se llenaron la contraseña y su confirmación. Cópiala antes de
            guardar y compártela por un medio seguro: no se volverá a mostrar.
        </p>

        <p v-if="copyFailed" class="form-error">
            No se pudo copiar. Selecciónala y cópiala a mano.
        </p>
    </div>
</template>

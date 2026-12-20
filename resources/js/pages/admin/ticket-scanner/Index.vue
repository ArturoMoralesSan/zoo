<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Html5Qrcode } from 'html5-qrcode';
import {
    Camera,
    CameraOff,
    Check,
    CircleCheck,
    CircleX,
    ScanLine,
    Search,
} from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, ref } from 'vue';

import AdminButton from '@/components/admin/AdminButton.vue';
import AdminCard from '@/components/admin/AdminCard.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import admin from '@/routes/admin';

interface ScannedTicket {
    id: number;
    status: string;
    type: { id: number; name: string | null };
    folio: string | null;
    paid_at: string | null;
    used_at: string | null;
    validated_by: string | null;
    customer: string | null;
    sale: {
        total: number;
        used: number;
        types: { name: string | null; count: number }[];
    };
}

interface ScanResult {
    // check: válido, falta confirmar · ok: quemado · error: no da acceso.
    kind: 'check' | 'ok' | 'error';
    message: string;
    ticket: ScannedTicket | null;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            {
                title: 'Control de acceso',
                href: admin.ticketScanner.index(),
            },
        ],
    },
});

const result = ref<ScanResult | null>(null);
const busy = ref(false);
const manualCode = ref('');
const pendingCode = ref('');

const send = async (code: string, preview: boolean) => {
    if (busy.value || !code.trim()) {
        return;
    }

    busy.value = true;

    try {
        const response = await fetch(admin.ticketScanner.store().url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN':
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') ?? '',
            },
            body: JSON.stringify({ qr_token: code, preview }),
        });
        const body = await response.json();
        const ticket: ScannedTicket | null = body.data?.ticket ?? null;

        if (!response.ok) {
            result.value = {
                kind: 'error',
                message: body.message ?? 'No se pudo validar el boleto.',
                ticket,
            };
        } else if (preview) {
            pendingCode.value = code;
            result.value = { kind: 'check', message: 'Boleto válido', ticket };
        } else {
            result.value = { kind: 'ok', message: 'Acceso permitido', ticket };
        }
    } catch {
        result.value = {
            kind: 'error',
            message:
                'No hubo respuesta del servidor. Escanea el boleto otra vez antes de dejar pasar.',
            ticket: null,
        };
    } finally {
        busy.value = false;
    }
};

// Leer solo muestra los datos; el boleto se usa al confirmar.
const scan = (code: string) => send(code, true);

const submitManual = async () => {
    const code = manualCode.value;

    manualCode.value = '';
    await scan(code);
};

/*
 * El QR sigue frente a la cámara después de leerlo: se ignora hasta que deja
 * de verse un momento, o el boleto recién quemado saldría como "ya usado".
 */
const SAME_CODE_MS = 3000;
let lastCode = '';
let lastSeen = 0;

const onDecoded = (code: string) => {
    const now = Date.now();
    const repeated = code === lastCode && now - lastSeen < SAME_CODE_MS;

    // Otro boleto mientras se envía uno: se leerá al terminar.
    if (busy.value && !repeated) {
        return;
    }

    lastCode = code;
    lastSeen = now;

    if (!repeated) {
        void scan(code);
    }
};

const scanning = ref(false);
const cameraError = ref('');
let scanner: Html5Qrcode | null = null;

const stopCamera = async () => {
    const current = scanner;

    scanner = null;

    try {
        if (current?.isScanning) {
            await current.stop();
        }

        current?.clear();
    } catch {
        // La cámara ya estaba detenida.
    }

    scanning.value = false;
};

const startCamera = async () => {
    cameraError.value = '';
    scanning.value = true;
    await nextTick();

    try {
        scanner = new Html5Qrcode('ticket-qr-reader');

        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 230, height: 230 }, aspectRatio: 1 },
            onDecoded,
            () => {},
        );
    } catch {
        await stopCamera();
        cameraError.value =
            'No se pudo abrir la cámara. Permite su uso en el navegador (requiere https) o escribe el código.';
    }
};

onBeforeUnmount(stopCamera);

const saleText = (ticket: ScannedTicket) =>
    ticket.sale.types
        .map((type) => `${type.count} ${type.name ?? 'Boleto'}`)
        .join(', ');

const dateTime = (value: string | null) =>
    value
        ? new Date(value).toLocaleString('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';
</script>

<template>
    <Head title="Control de acceso" />

    <div
        class="flex h-full flex-1 flex-col gap-5 overflow-x-auto bg-[#F2F7F4] p-4 sm:p-5"
    >
        <PageHeader
            title="Control de acceso"
            description="Escanea el QR de los boletos para dar acceso y marcarlos como usados."
            section="Taquilla"
            :icon="ScanLine"
        />

        <div class="grid gap-5 lg:grid-cols-2">
            <AdminCard
                title="Escanear"
                description="Usa la cámara, un lector de códigos o escribe el código."
                :icon="ScanLine"
            >
                <div class="space-y-4">
                    <div
                        v-if="scanning"
                        class="mx-auto aspect-square w-full max-w-sm overflow-hidden rounded-2xl border border-[#DCE7DF] bg-black"
                    >
                        <div id="ticket-qr-reader" class="h-full w-full" />
                    </div>

                    <AdminButton
                        type="button"
                        :variant="scanning ? 'secondary' : 'primary'"
                        :icon="scanning ? CameraOff : Camera"
                        @click="scanning ? stopCamera() : startCamera()"
                    >
                        {{ scanning ? 'Detener cámara' : 'Abrir cámara' }}
                    </AdminButton>

                    <p v-if="cameraError" class="form-error">
                        {{ cameraError }}
                    </p>

                    <form
                        class="flex flex-col gap-3 sm:flex-row sm:items-end"
                        @submit.prevent="submitManual"
                    >
                        <div class="form-field flex-1">
                            <label for="ticket-code" class="form-label">
                                Código del boleto
                            </label>
                            <input
                                id="ticket-code"
                                v-model="manualCode"
                                type="text"
                                autocomplete="off"
                                autofocus
                                class="form-input"
                            />
                        </div>

                        <AdminButton
                            type="submit"
                            variant="secondary"
                            :icon="Search"
                        >
                            Validar
                        </AdminButton>
                    </form>
                </div>
            </AdminCard>

            <div
                role="status"
                aria-live="assertive"
                class="flex min-h-72 flex-col items-center justify-center gap-3 rounded-2xl border-2 p-6 text-center"
                :class="{
                    'border-dashed border-[#c8dccf] bg-white text-[#718477]':
                        !result,
                    'border-green-600 bg-green-50 text-green-800':
                        result?.kind === 'ok',
                    'border-amber-500 bg-amber-50 text-amber-800':
                        result?.kind === 'check',
                    'border-red-600 bg-red-50 text-red-800':
                        result?.kind === 'error',
                }"
            >
                <template v-if="result">
                    <CircleX v-if="result.kind === 'error'" :size="56" />
                    <CircleCheck v-else :size="56" />

                    <p class="text-lg font-semibold">{{ result.message }}</p>

                    <template v-if="result.ticket">
                        <p class="text-3xl font-bold break-words">
                            {{ result.ticket.type.name ?? 'Boleto' }}
                        </p>

                        <div class="space-y-1 text-base">
                            <p>
                                Cliente:
                                <strong>{{
                                    result.ticket.customer ??
                                    'Venta en taquilla sin cuenta'
                                }}</strong>
                            </p>
                            <p>
                                {{
                                    result.ticket.sale.total > 1
                                        ? `Comprado con ${result.ticket.sale.total - 1} más. La venta: ${saleText(result.ticket)}`
                                        : 'Es el único boleto de la venta'
                                }}
                            </p>
                            <p v-if="result.ticket.sale.total > 1">
                                {{ result.ticket.sale.used }} de
                                {{ result.ticket.sale.total }} ya usados
                            </p>
                            <p class="text-sm">
                                Venta {{ result.ticket.folio ?? '—' }} ·
                                {{ dateTime(result.ticket.paid_at) }}
                            </p>
                        </div>

                        <p
                            v-if="
                                result.kind === 'error' && result.ticket.used_at
                            "
                            class="text-sm font-semibold"
                        >
                            Usado {{ dateTime(result.ticket.used_at) }}
                            <template v-if="result.ticket.validated_by">
                                · Validó {{ result.ticket.validated_by }}
                            </template>
                        </p>
                    </template>

                    <AdminButton
                        v-if="result.kind === 'check'"
                        type="button"
                        variant="primary"
                        :icon="Check"
                        :loading="busy"
                        loading-text="Marcando..."
                        @click="send(pendingCode, false)"
                    >
                        Dar acceso y marcar como usado
                    </AdminButton>
                </template>

                <template v-else>
                    <ScanLine :size="44" />
                    <p class="text-sm">
                        Aquí verás el tipo de boleto y si da acceso.
                    </p>
                </template>
            </div>
        </div>
    </div>
</template>

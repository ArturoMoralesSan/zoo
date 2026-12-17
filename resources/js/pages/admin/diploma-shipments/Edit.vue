<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowLeft, FileDown, MapPin, Save, Truck } from 'lucide-vue-next';

import AdminButton from '@/components/admin/AdminButton.vue';
import AdminCard from '@/components/admin/AdminCard.vue';
import CancelButton from '@/components/admin/CancelButton.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import admin from '@/routes/admin';

interface Shipment {
    id: number;
    recipient_name: string;
    email: string | null;
    address: string;
    postal_code: string;
    city: string | null;
    phone: string | null;
    status: string;
    status_label: string;
    tracking_number: string | null;
    notes: string | null;
    shipped_at: string | null;
    created_at: string;
}

const props = defineProps<{
    shipment: Shipment;
    statuses: { value: string; label: string }[];
}>();

const form = useForm({
    status: props.shipment.status,
    tracking_number: props.shipment.tracking_number ?? '',
    notes: props.shipment.notes ?? '',
});

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

const submit = (): void => {
    form.put(admin.diplomaShipments.update(props.shipment.id).url);
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            {
                title: 'Envíos de diplomas',
                href: admin.diplomaShipments.index,
            },
            { title: 'Atender envío' },
        ],
    },
});
</script>

<template>
    <Head title="Atender envío de diploma" />

    <div
        class="flex h-full flex-1 flex-col gap-5 overflow-x-auto bg-[#F2F7F4] p-4 sm:p-5"
    >
        <PageHeader
            title="Atender envío de diploma"
            description="Imprime el diploma de este visitante y envíalo a esta dirección."
            section="Gamificación"
            :icon="Truck"
            :action-icon="ArrowLeft"
            action-label="Volver a envíos"
            :action-href="admin.diplomaShipments.index().url"
        />

        <AdminCard title="Destinatario" :icon="MapPin">
            <a
                :href="admin.diplomaShipments.pdf(shipment.id).url"
                target="_blank"
                rel="noopener"
                class="mb-5 inline-flex items-center gap-2 rounded-lg border border-[#c8dccf] bg-white px-4 py-2 text-sm font-medium text-[#187744] transition hover:bg-[#F2F7F4]"
            >
                <FileDown class="h-4 w-4" />
                Abrir diploma para imprimir
            </a>

            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[#718477]">Nombre</dt>
                    <dd class="font-medium text-[#244334]">
                        {{ shipment.recipient_name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Correo</dt>
                    <dd class="font-medium break-all text-[#244334]">
                        {{ shipment.email || 'Cuenta eliminada' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-[#718477]">Dirección</dt>
                    <dd class="text-[#244334]">
                        {{ shipment.address }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Código postal</dt>
                    <dd class="text-[#244334]">
                        {{ shipment.postal_code }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Ciudad</dt>
                    <dd class="text-[#244334]">{{ shipment.city || '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Teléfono</dt>
                    <dd class="text-[#244334]">
                        {{ shipment.phone || '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Solicitado</dt>
                    <dd class="text-[#244334]">
                        {{ formatDate(shipment.created_at) }}
                    </dd>
                </div>
                <div v-if="shipment.shipped_at">
                    <dt class="text-[#718477]">Enviado</dt>
                    <dd class="text-[#244334]">
                        {{ formatDate(shipment.shipped_at) }}
                    </dd>
                </div>
            </dl>
        </AdminCard>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <AdminCard title="Envío" :icon="Truck">
                <div class="flex flex-col gap-6">
                    <div class="form-field">
                        <label for="status" class="form-label">
                            Estado <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="status"
                            v-model="form.status"
                            :class="[
                                'form-input',
                                form.errors.status && 'form-input-error',
                            ]"
                        >
                            <option
                                v-for="option in statuses"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <p class="form-help">
                            Si lo cancelas, el visitante puede volver a pedirlo
                            desde la app.
                        </p>
                        <p v-if="form.errors.status" class="form-error">
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div class="form-field">
                        <label for="tracking_number" class="form-label">
                            Número de guía
                        </label>
                        <input
                            id="tracking_number"
                            v-model="form.tracking_number"
                            type="text"
                            maxlength="100"
                            placeholder="Opcional"
                            :class="[
                                'form-input',
                                form.errors.tracking_number &&
                                    'form-input-error',
                            ]"
                        />
                        <p class="form-help">El visitante lo ve en la app.</p>
                        <p
                            v-if="form.errors.tracking_number"
                            class="form-error"
                        >
                            {{ form.errors.tracking_number }}
                        </p>
                    </div>

                    <div class="form-field">
                        <label for="notes" class="form-label">Notas</label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="3"
                            maxlength="2000"
                            :class="[
                                'form-input',
                                form.errors.notes && 'form-input-error',
                            ]"
                        />
                        <p class="form-help">
                            Solo las ve el personal del panel.
                        </p>
                        <p v-if="form.errors.notes" class="form-error">
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>
            </AdminCard>

            <div
                class="flex flex-col-reverse gap-3 border-t border-[#DCE7DF] pt-5 sm:flex-row sm:items-center sm:justify-end"
            >
                <CancelButton
                    :href="admin.diplomaShipments.index().url"
                    :icon="ArrowLeft"
                    label="Cancelar"
                />

                <AdminButton
                    type="submit"
                    :icon="Save"
                    :loading="form.processing"
                    loading-text="Guardando..."
                >
                    Guardar
                </AdminButton>
            </div>
        </form>
    </div>
</template>

<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Info, Save, UserRound, UserX } from 'lucide-vue-next';
import Swal from 'sweetalert2';
import { computed, watch } from 'vue';

import AdminButton from '@/components/admin/AdminButton.vue';
import AdminCard from '@/components/admin/AdminCard.vue';
import CancelButton from '@/components/admin/CancelButton.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import admin from '@/routes/admin';

interface DeletionRequest {
    id: number;
    name: string;
    email: string;
    message: string | null;
    status: string;
    status_label: string;
    notes: string | null;
    account_deleted: boolean;
    handled_at: string | null;
    handled_by: string | null;
    created_at: string | null;
}

interface Account {
    id: number;
    name: string;
    email: string;
    created_at: string | null;
    points: number;
    card_captures_count: number;
    ticket_orders_count: number;
    donations_count: number;
    can_delete: boolean;
}

const props = defineProps<{
    request: DeletionRequest;
    account: Account | null;
    statuses: { value: string; label: string }[];
}>();

const form = useForm({
    status: props.request.status,
    notes: props.request.notes ?? '',
    delete_account: false,
});

const canDeleteAccount = computed(
    () => props.account !== null && props.account.can_delete,
);

// Borrar la cuenta solo tiene sentido al marcarla como atendida.
watch(
    () => form.status,
    (status) => {
        if (status !== 'completed') {
            form.delete_account = false;
        }
    },
);

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

const submit = async (): Promise<void> => {
    if (form.delete_account) {
        const result = await Swal.fire({
            title: '¿Eliminar la cuenta?',
            text: `Se borrarán la cuenta de ${props.account?.email}, su perfil, tarjetas, puntos y canjes. Las compras y donaciones se conservan sin datos personales. No se puede deshacer.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar la cuenta',
            cancelButtonText: 'Cancelar',
            reverseButtons: true,
            focusCancel: true,
            confirmButtonColor: '#b91c1c',
            cancelButtonColor: '#6B7280',
        });

        if (!result.isConfirmed) {
            return;
        }
    }

    form.put(admin.accountDeletionRequests.update(props.request.id).url);
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            {
                title: 'Solicitudes de baja',
                href: admin.accountDeletionRequests.index,
            },
            { title: 'Atender solicitud' },
        ],
    },
});
</script>

<template>
    <Head title="Atender solicitud de baja" />

    <div
        class="flex h-full flex-1 flex-col gap-5 overflow-x-auto bg-[#F2F7F4] p-4 sm:p-5"
    >
        <PageHeader
            title="Atender solicitud de baja"
            description="Confirma por correo que quien escribe es el titular antes de eliminar la cuenta."
            section="Administración"
            :icon="UserX"
            :action-icon="ArrowLeft"
            action-label="Volver a solicitudes"
            :action-href="admin.accountDeletionRequests.index().url"
        />

        <AdminCard title="Solicitud" :icon="Info">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[#718477]">Nombre</dt>
                    <dd class="font-medium text-[#244334]">
                        {{ request.name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Correo</dt>
                    <dd class="font-medium break-all text-[#244334]">
                        {{ request.email }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Recibida</dt>
                    <dd class="text-[#244334]">
                        {{ formatDate(request.created_at) }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[#718477]">Estado</dt>
                    <dd class="text-[#244334]">
                        {{ request.status_label }}
                        <span v-if="request.handled_at" class="text-[#718477]">
                            · {{ formatDate(request.handled_at) }}
                            <template v-if="request.handled_by">
                                por {{ request.handled_by }}
                            </template>
                        </span>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-[#718477]">Mensaje</dt>
                    <dd class="whitespace-pre-line text-[#244334]">
                        {{ request.message || '—' }}
                    </dd>
                </div>
            </dl>
        </AdminCard>

        <AdminCard title="Cuenta con ese correo" :icon="UserRound">
            <p v-if="request.account_deleted" class="text-sm text-[#718477]">
                La cuenta ya se eliminó al atender esta solicitud.
            </p>

            <p v-else-if="!account" class="text-sm text-[#718477]">
                No hay ninguna cuenta con este correo. Responde a la persona
                para pedirle el correo con el que se registró.
            </p>

            <template v-else>
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-[#718477]">Nombre</dt>
                        <dd class="font-medium text-[#244334]">
                            {{ account.name }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#718477]">Registrada</dt>
                        <dd class="text-[#244334]">
                            {{ formatDate(account.created_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#718477]">Puntos</dt>
                        <dd class="text-[#244334]">{{ account.points }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#718477]">Tarjetas</dt>
                        <dd class="text-[#244334]">
                            {{ account.card_captures_count }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#718477]">Compras de boletos</dt>
                        <dd class="text-[#244334]">
                            {{ account.ticket_orders_count }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[#718477]">Donaciones</dt>
                        <dd class="text-[#244334]">
                            {{ account.donations_count }}
                        </dd>
                    </div>
                </dl>

                <p
                    v-if="!account.can_delete"
                    class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800"
                >
                    Es una cuenta del panel: no se elimina desde aquí, sino
                    desde Usuarios.
                </p>
            </template>
        </AdminCard>

        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <AdminCard title="Respuesta" :icon="Save">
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
                        <p v-if="form.errors.status" class="form-error">
                            {{ form.errors.status }}
                        </p>
                    </div>

                    <div class="form-field">
                        <label for="notes" class="form-label">Notas</label>
                        <textarea
                            id="notes"
                            v-model="form.notes"
                            rows="3"
                            maxlength="2000"
                            placeholder="Ejemplo: identidad confirmada por correo el 2 de diciembre."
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

                    <div
                        v-if="canDeleteAccount && form.status === 'completed'"
                        class="form-field"
                    >
                        <label
                            class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                        >
                            <input
                                v-model="form.delete_account"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 accent-[#b91c1c]"
                            />
                            <span>
                                <strong>Eliminar también la cuenta.</strong>
                                Hazlo solo si ya confirmaste que quien escribe
                                es el titular. No se puede deshacer.
                            </span>
                        </label>
                        <p v-if="form.errors.delete_account" class="form-error">
                            {{ form.errors.delete_account }}
                        </p>
                    </div>
                </div>
            </AdminCard>

            <div
                class="flex flex-col-reverse gap-3 border-t border-[#DCE7DF] pt-5 sm:flex-row sm:items-center sm:justify-end"
            >
                <CancelButton
                    :href="admin.accountDeletionRequests.index().url"
                    :icon="ArrowLeft"
                    label="Cancelar"
                />

                <AdminButton
                    type="submit"
                    :variant="form.delete_account ? 'danger' : 'primary'"
                    :icon="form.delete_account ? UserX : Save"
                    :loading="form.processing"
                    loading-text="Guardando..."
                >
                    {{
                        form.delete_account
                            ? 'Eliminar cuenta y guardar'
                            : 'Guardar'
                    }}
                </AdminButton>
            </div>
        </form>
    </div>
</template>

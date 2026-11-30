<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { UserX } from 'lucide-vue-next';
import { ref } from 'vue';

import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import TableActions from '@/components/admin/TableActions.vue';
import admin from '@/routes/admin';

type Status = 'pending' | 'completed' | 'rejected';

interface DeletionRequest {
    id: number;
    name: string;
    email: string;
    status: Status;
    status_label: string;
    has_account: boolean;
    account_deleted: boolean;
    created_at: string | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface RequestsPagination {
    data: DeletionRequest[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    requests: RequestsPagination;
    filters: {
        search?: string | null;
        status?: string | null;
    };
}>();

const statusLabels: Record<Status, string> = {
    pending: 'Pendientes',
    completed: 'Atendidas',
    rejected: 'Rechazadas',
};

const statusClasses: Record<Status, string> = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    completed: 'border-green-200 bg-green-50 text-green-700',
    rejected: 'border-gray-200 bg-gray-50 text-gray-600',
};

const search = ref(props.filters?.search ?? '');
const status = ref(props.filters?.status ?? '');

const hasFilters = (): boolean => Boolean(search.value.trim() || status.value);

const applyFilters = (): void => {
    router.get(
        admin.accountDeletionRequests.index().url,
        {
            search: search.value.trim() || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const clearFilters = (): void => {
    search.value = '';
    status.value = '';
    applyFilters();
};

const formatDate = (value: string | null): string =>
    value
        ? new Date(value).toLocaleString('es-MX', {
              dateStyle: 'medium',
              timeStyle: 'short',
          })
        : '—';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: admin.dashboard() },
            {
                title: 'Solicitudes de baja',
                href: admin.accountDeletionRequests.index,
            },
        ],
    },
});
</script>

<template>
    <Head title="Solicitudes de baja" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6">
        <PageHeader
            title="Solicitudes de baja"
            description="Personas que pidieron eliminar su cuenta desde la página pública, sin la app."
            section="Administración"
            :icon="UserX"
        />

        <DataTable
            :pagination="requests"
            :is-empty="requests.data.length === 0"
            :empty-colspan="5"
            :search="search"
            search-placeholder="Buscar por nombre o correo..."
            :has-filters="hasFilters()"
            @update:search="search = $event"
            @search="applyFilters"
            @clear-filters="clearFilters"
        >
            <template #filters>
                <select
                    v-model="status"
                    aria-label="Filtrar por estado"
                    class="h-[42px] w-full min-w-0 rounded-lg border border-[#bfcfc6] bg-white px-3 text-sm text-[#244334] transition outline-none focus:border-[#187744] focus:ring-2 focus:ring-[#187744]/10 sm:w-auto sm:min-w-[170px]"
                    @change="applyFilters"
                >
                    <option value="">Todos los estados</option>
                    <option
                        v-for="(label, value) in statusLabels"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
            </template>

            <template #active-filters>
                <span
                    v-if="search.trim()"
                    class="rounded-full border border-[#dce7df] bg-[#f2f7f4] px-3 py-1.5 text-xs text-[#244334]"
                >
                    Búsqueda: "{{ search.trim() }}"
                </span>

                <span
                    v-if="status"
                    class="rounded-full border border-[#dce7df] bg-[#f2f7f4] px-3 py-1.5 text-xs text-[#244334]"
                >
                    Estado: {{ statusLabels[status as Status] ?? status }}
                </span>
            </template>

            <template #table-head>
                <tr>
                    <th class="min-w-[220px] px-5 py-4 font-semibold sm:px-6">
                        Solicitante
                    </th>
                    <th class="px-5 py-4 font-semibold sm:px-6">Cuenta</th>
                    <th class="px-5 py-4 font-semibold sm:px-6">Estado</th>
                    <th class="px-5 py-4 font-semibold sm:px-6">Recibida</th>
                    <th class="px-5 py-4 text-right font-semibold sm:px-6">
                        Acciones
                    </th>
                </tr>
            </template>

            <template #table-body>
                <tr
                    v-for="item in requests.data"
                    :key="item.id"
                    class="transition-colors hover:bg-[#F5F9F6]"
                >
                    <td class="px-5 py-4 sm:px-6">
                        <p class="font-medium text-[#244334]">
                            {{ item.name }}
                        </p>
                        <p class="mt-0.5 text-xs break-all text-[#718477]">
                            {{ item.email }}
                        </p>
                    </td>

                    <td class="px-5 py-4 text-sm sm:px-6">
                        <span
                            v-if="item.account_deleted"
                            class="text-[#718477]"
                        >
                            Eliminada
                        </span>
                        <span
                            v-else-if="item.has_account"
                            class="font-medium text-[#187744]"
                        >
                            Existe
                        </span>
                        <span v-else class="text-[#718477]">
                            Sin cuenta con ese correo
                        </span>
                    </td>

                    <td class="px-5 py-4 sm:px-6">
                        <span
                            :class="[
                                'inline-flex rounded-full border px-2.5 py-1 text-xs font-medium',
                                statusClasses[item.status],
                            ]"
                        >
                            {{ item.status_label }}
                        </span>
                    </td>

                    <td class="px-5 py-4 text-sm text-[#42604C] sm:px-6">
                        {{ formatDate(item.created_at) }}
                    </td>

                    <TableActions
                        :edit-url="
                            admin.accountDeletionRequests.edit(item.id).url
                        "
                        item-name="solicitud"
                        :show-delete="false"
                    />
                </tr>
            </template>

            <template #empty>
                <div
                    class="flex min-h-[260px] flex-col items-center justify-center p-8 text-center"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#EAF2EC] text-[#66816F]"
                    >
                        <UserX class="h-6 w-6" />
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-[#244334]">
                        No se encontraron solicitudes
                    </h3>

                    <p class="mt-1 max-w-md text-sm text-[#718477]">
                        {{
                            hasFilters()
                                ? 'No hay solicitudes que coincidan con los filtros.'
                                : 'Todavía nadie ha pedido la baja desde la página pública.'
                        }}
                    </p>
                </div>
            </template>
        </DataTable>
    </div>
</template>

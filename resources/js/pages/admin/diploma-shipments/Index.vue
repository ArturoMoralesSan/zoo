<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Truck } from 'lucide-vue-next';
import { ref } from 'vue';

import DataTable from '@/components/admin/DataTable.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import TableActions from '@/components/admin/TableActions.vue';
import admin from '@/routes/admin';

type Status = 'pending' | 'shipped' | 'cancelled';

interface Shipment {
    id: number;
    recipient_name: string;
    email: string | null;
    address: string;
    postal_code: string;
    city: string | null;
    status: Status;
    status_label: string;
    tracking_number: string | null;
    shipped_at: string | null;
    created_at: string;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface ShipmentsPagination {
    data: Shipment[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
}

const props = defineProps<{
    shipments: ShipmentsPagination;
    filters: {
        search?: string | null;
        status?: string | null;
    };
    statuses: { value: Status; label: string }[];
}>();

const statusClasses: Record<Status, string> = {
    pending: 'border-amber-200 bg-amber-50 text-amber-700',
    shipped: 'border-green-200 bg-green-50 text-green-700',
    cancelled: 'border-gray-200 bg-gray-50 text-gray-600',
};

const search = ref(props.filters?.search ?? '');
const status = ref(props.filters?.status ?? '');

const hasFilters = (): boolean => Boolean(search.value.trim() || status.value);

const statusLabel = (value: string): string =>
    props.statuses.find((item) => item.value === value)?.label ?? value;

const applyFilters = (): void => {
    router.get(
        admin.diplomaShipments.index().url,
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
                title: 'Envíos de diplomas',
                href: admin.diplomaShipments.index,
            },
        ],
    },
});
</script>

<template>
    <Head title="Envíos de diplomas" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6">
        <PageHeader
            title="Envíos de diplomas"
            description="Visitantes que pidieron desde la app recibir su diploma impreso a domicilio."
            section="Gamificación"
            :icon="Truck"
        />

        <DataTable
            :pagination="shipments"
            :is-empty="shipments.data.length === 0"
            :empty-colspan="5"
            :search="search"
            search-placeholder="Buscar por nombre, correo o código postal..."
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
                        v-for="item in statuses"
                        :key="item.value"
                        :value="item.value"
                    >
                        {{ item.label }}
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
                    Estado: {{ statusLabel(status) }}
                </span>
            </template>

            <template #table-head>
                <tr>
                    <th class="min-w-[200px] px-5 py-4 font-semibold sm:px-6">
                        Destinatario
                    </th>
                    <th class="min-w-[240px] px-5 py-4 font-semibold sm:px-6">
                        Dirección
                    </th>
                    <th class="px-5 py-4 font-semibold sm:px-6">Estado</th>
                    <th class="px-5 py-4 font-semibold sm:px-6">Solicitado</th>
                    <th class="px-5 py-4 text-right font-semibold sm:px-6">
                        Acciones
                    </th>
                </tr>
            </template>

            <template #table-body>
                <tr
                    v-for="item in shipments.data"
                    :key="item.id"
                    class="transition-colors hover:bg-[#F5F9F6]"
                >
                    <td class="px-5 py-4 sm:px-6">
                        <p class="font-medium text-[#244334]">
                            {{ item.recipient_name }}
                        </p>
                        <p
                            v-if="item.email"
                            class="mt-0.5 text-xs break-all text-[#718477]"
                        >
                            {{ item.email }}
                        </p>
                    </td>

                    <td class="px-5 py-4 text-sm text-[#42604C] sm:px-6">
                        <p>{{ item.address }}</p>
                        <p class="mt-0.5 text-xs text-[#718477]">
                            C.P. {{ item.postal_code
                            }}<template v-if="item.city">
                                · {{ item.city }}</template
                            >
                        </p>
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
                        <p
                            v-if="item.tracking_number"
                            class="mt-1 text-xs text-[#718477]"
                        >
                            Guía: {{ item.tracking_number }}
                        </p>
                    </td>

                    <td class="px-5 py-4 text-sm text-[#42604C] sm:px-6">
                        {{ formatDate(item.created_at) }}
                    </td>

                    <TableActions
                        :edit-url="admin.diplomaShipments.edit(item.id).url"
                        item-name="envío"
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
                        <Truck class="h-6 w-6" />
                    </div>

                    <h3 class="mt-4 text-sm font-semibold text-[#244334]">
                        No se encontraron envíos
                    </h3>

                    <p class="mt-1 max-w-md text-sm text-[#718477]">
                        {{
                            hasFilters()
                                ? 'No hay envíos que coincidan con los filtros.'
                                : 'Todavía nadie ha pedido su diploma a domicilio.'
                        }}
                    </p>
                </div>
            </template>
        </DataTable>
    </div>
</template>

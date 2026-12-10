<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    Award,
    Eye,
    FileImage,
    Image as ImageIcon,
    Info,
    PenLine,
    Save,
    ShieldCheck,
    Trash2,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref } from 'vue';

import ActiveSwitch from '@/components/admin/ActiveSwitch.vue';
import AdminButton from '@/components/admin/AdminButton.vue';
import AdminCard from '@/components/admin/AdminCard.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import admin from '@/routes/admin';

interface Level {
    id: number;
    name: string;
    min_points: number;
}

interface DiplomaSetting {
    is_enabled: boolean;
    level_id: number | null;
    min_donation_amount: number | null;
    signer_name: string | null;
    signer_title: string | null;
    letterhead_url: string | null;
}

const props = defineProps<{
    setting: DiplomaSetting;
    levels: Level[];
}>();

const form = useForm({
    is_enabled: props.setting.is_enabled,
    level_id:
        props.setting.level_id === null ? '' : String(props.setting.level_id),
    min_donation_amount: props.setting.min_donation_amount as
        number | null | '',
    signer_name: props.setting.signer_name ?? '',
    signer_title: props.setting.signer_title ?? '',
    letterhead: null as File | null,
    remove_letterhead: false,
});

const letterheadInput = ref<HTMLInputElement | null>(null);
const letterheadObjectUrl = ref<string | null>(null);

// Lo que se verá al guardar: el archivo nuevo, el guardado o ninguno.
const letterheadPreview = computed(() => {
    if (letterheadObjectUrl.value) {
        return letterheadObjectUrl.value;
    }

    return form.remove_letterhead ? null : props.setting.letterhead_url;
});

const releaseObjectUrl = () => {
    if (letterheadObjectUrl.value) {
        URL.revokeObjectURL(letterheadObjectUrl.value);
        letterheadObjectUrl.value = null;
    }
};

const handleLetterheadChange = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;

    releaseObjectUrl();
    form.letterhead = file;
    form.remove_letterhead = false;

    if (file) {
        letterheadObjectUrl.value = URL.createObjectURL(file);
    }
};

const removeLetterhead = () => {
    releaseObjectUrl();
    form.letterhead = null;
    form.remove_letterhead = props.setting.letterhead_url !== null;

    if (letterheadInput.value) {
        letterheadInput.value.value = '';
    }
};

onBeforeUnmount(releaseObjectUrl);

const submit = () => {
    // POST con _method: PUT, porque PHP no lee archivos en un PUT multipart.
    form.transform((data) => ({
        ...data,
        _method: 'put',
        level_id: data.level_id === '' ? null : Number(data.level_id),
        min_donation_amount:
            data.min_donation_amount === '' ? null : data.min_donation_amount,
    })).post(admin.diploma.update().url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            releaseObjectUrl();
            form.letterhead = null;
            form.remove_letterhead = false;

            if (letterheadInput.value) {
                letterheadInput.value.value = '';
            }
        },
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Panel',
                href: admin.dashboard(),
            },
            {
                title: 'Diploma',
                href: admin.diploma.edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Diploma" />

    <div
        class="flex h-full flex-1 flex-col gap-5 overflow-x-auto bg-[#F2F7F4] p-4 sm:p-5"
    >
        <PageHeader
            title="Diploma de reconocimiento"
            description="El visitante descarga desde la app un diploma en PDF cuando cumple al menos una de las condiciones."
            section="Fidelización"
            :icon="Award"
        >
            <template #actions>
                <!-- Enlace normal: la vista previa es un PDF, no una página Inertia. -->
                <a
                    :href="admin.diploma.preview().url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center gap-2 rounded-lg border-b-[3px] border-b-[#092f1a] bg-[#187642] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#126236] focus:ring-2 focus:ring-[#187642]/20 focus:outline-none sm:text-[13px]"
                >
                    <Eye :size="16" />
                    <span>Vista previa</span>
                </a>
            </template>
        </PageHeader>

        <form class="space-y-5" @submit.prevent="submit">
            <AdminCard
                title="Condiciones"
                description="Basta con cumplir una. Deja una vacía para que no cuente."
                :icon="ShieldCheck"
            >
                <div class="space-y-5">
                    <ActiveSwitch
                        id="is_enabled"
                        v-model="form.is_enabled"
                        description="Si está inactivo, la app no ofrece el diploma."
                        :error="form.errors.is_enabled"
                    />

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="level_id" class="form-label">
                                Nivel mínimo
                            </label>

                            <div class="form-select-wrapper">
                                <select
                                    id="level_id"
                                    v-model="form.level_id"
                                    class="form-select appearance-none"
                                    :class="{
                                        'form-input-error':
                                            form.errors.level_id,
                                    }"
                                >
                                    <option value="">El nivel no cuenta</option>
                                    <option
                                        v-for="level in props.levels"
                                        :key="level.id"
                                        :value="String(level.id)"
                                    >
                                        {{ level.name }} (desde
                                        {{ level.min_points }} pts)
                                    </option>
                                </select>
                            </div>

                            <p class="form-help">
                                Ese nivel o uno superior da derecho al diploma.
                            </p>

                            <p v-if="form.errors.level_id" class="form-error">
                                {{ form.errors.level_id }}
                            </p>
                        </div>

                        <div class="form-field">
                            <label for="min_donation_amount" class="form-label">
                                Total donado mínimo (MXN)
                            </label>

                            <input
                                id="min_donation_amount"
                                v-model.number="form.min_donation_amount"
                                type="number"
                                min="1"
                                step="0.01"
                                placeholder="Las donaciones no cuentan"
                                class="form-input"
                                :class="{
                                    'form-input-error':
                                        form.errors.min_donation_amount,
                                }"
                            />

                            <p class="form-help">
                                Suma de todas sus donaciones completadas.
                            </p>

                            <p
                                v-if="form.errors.min_donation_amount"
                                class="form-error"
                            >
                                {{ form.errors.min_donation_amount }}
                            </p>
                        </div>
                    </div>

                    <div class="form-info">
                        <Info :size="18" class="form-info-icon" />

                        <p class="form-info-text">
                            Las donaciones hechas desde la app quedan pendientes
                            hasta que haya pasarela de pago, así que por ahora
                            solo cuentan las registradas en el panel.
                        </p>
                    </div>
                </div>
            </AdminCard>

            <AdminCard
                title="Membrete"
                description="Opcional. Reemplaza la franja verde con el logo en la parte superior del diploma."
                :icon="ImageIcon"
            >
                <div class="space-y-4">
                    <div class="form-field">
                        <label for="letterhead" class="form-label">
                            Imagen del membrete
                        </label>

                        <div class="form-upload">
                            <div class="form-upload-icon">
                                <FileImage :size="22" />
                            </div>

                            <p class="form-upload-title">
                                {{
                                    form.letterhead?.name ??
                                    'Selecciona una imagen'
                                }}
                            </p>

                            <p class="form-upload-description">
                                PNG o JPG, mínimo 1200 px de ancho, máximo 4 MB.
                                Se ajusta sin deformarse a una franja de 8:1
                                (por ejemplo 2400 × 300 px); usa fondo blanco o
                                transparente.
                            </p>

                            <input
                                id="letterhead"
                                ref="letterheadInput"
                                type="file"
                                accept=".png,.jpg,.jpeg,image/png,image/jpeg"
                                class="form-upload-input"
                                @change="handleLetterheadChange"
                            />
                        </div>

                        <p v-if="form.errors.letterhead" class="form-error">
                            {{ form.errors.letterhead }}
                        </p>
                    </div>

                    <div v-if="letterheadPreview" class="form-preview">
                        <img
                            :src="letterheadPreview"
                            alt="Membrete del diploma"
                            class="form-preview-image object-contain"
                        />

                        <div class="form-preview-footer">
                            <p class="form-preview-name">
                                {{
                                    form.letterhead
                                        ? 'Nuevo membrete (se aplica al guardar)'
                                        : 'Membrete actual'
                                }}
                            </p>

                            <button
                                type="button"
                                class="form-remove-button"
                                @click="removeLetterhead"
                            >
                                <Trash2 :size="16" />
                                Quitar
                            </button>
                        </div>
                    </div>

                    <p v-else-if="form.remove_letterhead" class="form-help">
                        El membrete se quitará al guardar; el diploma volverá a
                        la franja verde con el logo.
                    </p>
                </div>
            </AdminCard>

            <AdminCard
                title="Firma"
                description="Opcional. Aparece en la esquina inferior del diploma."
                :icon="PenLine"
            >
                <div class="form-grid">
                    <div class="form-field">
                        <label for="signer_name" class="form-label">
                            Nombre de quien firma
                        </label>

                        <input
                            id="signer_name"
                            v-model="form.signer_name"
                            type="text"
                            maxlength="120"
                            placeholder="Ej. Dra. Ana López"
                            autocomplete="off"
                            class="form-input"
                            :class="{
                                'form-input-error': form.errors.signer_name,
                            }"
                        />

                        <p v-if="form.errors.signer_name" class="form-error">
                            {{ form.errors.signer_name }}
                        </p>
                    </div>

                    <div class="form-field">
                        <label for="signer_title" class="form-label">
                            Cargo
                        </label>

                        <input
                            id="signer_title"
                            v-model="form.signer_title"
                            type="text"
                            maxlength="120"
                            placeholder="Ej. Directora del zoológico"
                            autocomplete="off"
                            class="form-input"
                            :class="{
                                'form-input-error': form.errors.signer_title,
                            }"
                        />

                        <p v-if="form.errors.signer_title" class="form-error">
                            {{ form.errors.signer_title }}
                        </p>
                    </div>
                </div>
            </AdminCard>

            <div
                class="flex flex-col gap-4 border-t border-[#DCE7DF] pt-5 sm:flex-row sm:items-center sm:justify-end"
            >
                <AdminButton
                    type="submit"
                    variant="primary"
                    :icon="Save"
                    :loading="form.processing"
                    loading-text="Guardando..."
                    :disabled="form.processing"
                >
                    Guardar cambios
                </AdminButton>
            </div>
        </form>
    </div>
</template>

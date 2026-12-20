<script setup lang="ts">
import { Crop, FileImage, Trash2, Undo2, Upload } from 'lucide-vue-next';
import { computed, ref } from 'vue';

import ImageCropDialog from '@/components/admin/ImageCropDialog.vue';
import { useObjectUrl } from '@/composables/useObjectUrl';
import { cropOrigin } from '@/lib/imageCrop';
import { REWARD_IMAGE_PROFILE } from '@/lib/imageOptimize';
import { storageUrl } from '@/lib/modelPreview';

/*
 * Imagen de la recompensa: la actual (con opción de quitarla) y el selector
 * de una nueva, que pasa por el recorte. Nada cambia hasta guardar.
 */
withDefaults(
    defineProps<{
        currentPath?: string | null;
        alt?: string;
        error?: string;
    }>(),
    { currentPath: null, alt: '', error: '' },
);

const file = defineModel<File | null>('file', { required: true });
const remove = defineModel<boolean>('remove', { default: false });

const previewUrl = useObjectUrl(() => file.value);

const cropOpen = ref(false);
const cropFrom = ref<File | null>(null);

const openCrop = (source: File) => {
    cropFrom.value = source;
    cropOpen.value = true;
};

const handleFile = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const picked = input.files?.[0] ?? null;

    // Permite volver a elegir el mismo archivo tras cancelar.
    input.value = '';

    if (picked) {
        openCrop(picked);
    }
};

const recropSource = computed(() => {
    const source = file.value ? cropOrigin(file.value) : null;

    return source instanceof File ? source : null;
});
</script>

<template>
    <div class="space-y-4">
        <div
            v-if="currentPath && !file"
            class="flex flex-col gap-5 rounded-xl border border-[#DCE7DF] bg-[#F7FAF8] p-4 sm:flex-row sm:items-center"
        >
            <img
                v-if="!remove"
                :src="storageUrl(currentPath) ?? ''"
                :alt="alt"
                class="h-32 w-32 shrink-0 rounded-lg border border-[#DCE7DF] bg-white object-contain"
            />

            <div class="flex flex-col items-start gap-3">
                <p
                    class="flex items-center gap-2 text-sm font-semibold text-[#244334]"
                >
                    <FileImage :size="16" />
                    {{
                        remove
                            ? 'La imagen se eliminará al guardar'
                            : 'Imagen actual'
                    }}
                </p>

                <button
                    v-if="remove"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-[#c8dccf] bg-white px-4 py-2.5 text-sm font-semibold text-[#244334] transition hover:bg-[#F2F7F4]"
                    @click="remove = false"
                >
                    <Undo2 :size="16" />
                    Conservar imagen
                </button>

                <button
                    v-else
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50"
                    @click="remove = true"
                >
                    <Trash2 :size="16" />
                    Eliminar imagen
                </button>
            </div>
        </div>

        <div class="form-field">
            <label for="image" class="form-label">
                {{ currentPath ? 'Reemplazar imagen' : 'Imagen' }}
            </label>

            <label for="image" class="form-upload">
                <img
                    v-if="previewUrl"
                    :src="previewUrl"
                    :alt="file?.name"
                    class="h-32 w-auto rounded-lg object-contain"
                />

                <div v-else class="form-upload-icon">
                    <Upload :size="22" />
                </div>

                <span class="form-upload-title break-all">
                    {{ file?.name || 'Selecciona una imagen' }}
                </span>

                <span class="form-upload-description">
                    JPG, JPEG, PNG o WEBP · Máximo 5 MB
                </span>

                <input
                    id="image"
                    type="file"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="form-upload-input"
                    @change="handleFile"
                />
            </label>

            <div v-if="file" class="flex flex-wrap gap-4">
                <button
                    v-if="recropSource"
                    type="button"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-[#187744] hover:underline"
                    @click="openCrop(recropSource)"
                >
                    <Crop :size="16" />
                    Recortar de nuevo
                </button>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 text-sm font-semibold text-red-600 hover:underline"
                    @click="file = null"
                >
                    <Trash2 :size="16" />
                    Quitar selección
                </button>
            </div>

            <p v-if="error" class="form-error">
                {{ error }}
            </p>
        </div>

        <ImageCropDialog
            v-model:open="cropOpen"
            :source="cropFrom"
            :profile="REWARD_IMAGE_PROFILE"
            title="Recortar imagen de la recompensa"
            @cropped="file = $event"
            @skip="file = cropFrom"
        />
    </div>
</template>

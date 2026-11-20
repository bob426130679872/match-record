<script setup lang="ts">
import { ChevronLeft, ChevronRight, ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import type { Photo } from '@/types';

/**
 * 相簿大圖檢視：v-model 是正在看的照片索引，null 代表關閉。
 * 左右鍵或按鈕切換上一張／下一張。
 */
const props = defineProps<{ photos: Photo[]; fallbackTitle: string }>();
const index = defineModel<number | null>({ required: true });

const photo = computed(() =>
    index.value === null ? null : (props.photos[index.value] ?? null),
);
const hasMany = computed(() => props.photos.length > 1);

function step(delta: number) {
    if (index.value === null || props.photos.length === 0) {
        return;
    }
    const n = props.photos.length;
    index.value = (index.value + delta + n) % n;
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowLeft') {
        step(-1);
    } else if (event.key === 'ArrowRight') {
        step(1);
    }
}
</script>

<template>
    <Dialog
        :open="photo !== null"
        @update:open="(open) => !open && (index = null)"
    >
        <DialogContent
            class="max-w-5xl gap-2 p-2 sm:max-w-5xl"
            @keydown="onKeydown"
        >
            <DialogTitle class="sr-only">{{
                photo?.caption ?? fallbackTitle
            }}</DialogTitle>
            <div v-if="photo" class="relative">
                <img
                    :key="photo.id"
                    :src="photo.url"
                    :alt="photo.caption ?? fallbackTitle"
                    class="max-h-[80vh] w-full rounded object-contain"
                />
                <template v-if="hasMany">
                    <button
                        type="button"
                        class="absolute top-1/2 left-2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white hover:bg-black/70"
                        aria-label="上一張"
                        @click="step(-1)"
                    >
                        <ChevronLeft class="size-6" />
                    </button>
                    <button
                        type="button"
                        class="absolute top-1/2 right-2 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-black/50 text-white hover:bg-black/70"
                        aria-label="下一張"
                        @click="step(1)"
                    >
                        <ChevronRight class="size-6" />
                    </button>
                </template>
            </div>
            <div v-if="photo" class="flex items-center gap-3 px-2 pb-1 text-sm">
                <p class="min-w-0 flex-1">{{ photo.caption }}</p>
                <span
                    v-if="hasMany"
                    class="shrink-0 text-muted-foreground tabular-nums"
                    >{{ (index ?? 0) + 1 }} / {{ photos.length }}</span
                >
                <a
                    :href="photo.url"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex shrink-0 items-center gap-1 text-muted-foreground hover:text-foreground"
                >
                    <ExternalLink class="size-4" /> 原圖
                </a>
            </div>
        </DialogContent>
    </Dialog>
</template>

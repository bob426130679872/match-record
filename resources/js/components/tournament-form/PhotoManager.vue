<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ImagePlus, Star, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import PhotoViewer from '@/components/PhotoViewer.vue';
import { Button } from '@/components/ui/button';
import {
    destroy,
    reorder,
    store,
    update,
} from '@/actions/App/Http/Controllers/PhotoController';
import type { Photo } from '@/types';

const props = defineProps<{
    tournamentId: number;
    photos: Photo[];
    coverPhotoId: number | null;
}>();

const MAX_BYTES = 15 * 1024 * 1024;
// 不明確列出 HEIC：iPhone 選照片時就會自動轉成 JPEG 上傳。
// 直接拖曳 HEIC 檔仍會送出，伺服器有 HEVC 解碼器（libheif-plugin-libde265）才能轉檔。
const ACCEPT = 'image/*';

const dragging = ref(false);
const queue = ref<{ name: string; progress: number; error?: string }[]>([]);
const uploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);
const viewing = ref<number | null>(null);

function uploadOne(file: File, index: number): Promise<void> {
    return new Promise((resolve) => {
        router.post(
            store.url(props.tournamentId),
            { photo: file },
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: true,
                only: ['tournament'],
                onProgress: (event) => {
                    queue.value[index].progress = event?.percentage ?? 0;
                },
                onError: (errors) => {
                    queue.value[index].error = errors.photo ?? '上傳失敗';
                },
                onFinish: () => resolve(),
            },
        );
    });
}

async function upload(files: FileList | File[]) {
    const list = Array.from(files);
    const start = queue.value.length;
    queue.value.push(
        ...list.map((file) => ({
            name: file.name,
            progress: 0,
            error: file.size > MAX_BYTES ? '超過 15MB' : undefined,
        })),
    );

    uploading.value = true;
    // 一張一張傳，避免同時塞爆主機；一張失敗不影響其他張
    for (const [i, file] of list.entries()) {
        if (!queue.value[start + i].error) {
            await uploadOne(file, start + i);
        }
    }
    uploading.value = false;
    queue.value = queue.value.filter((item) => item.error);
}

function onDrop(event: DragEvent) {
    dragging.value = false;
    if (event.dataTransfer?.files.length) {
        void upload(event.dataTransfer.files);
    }
}

function onPick(event: Event) {
    const input = event.target as HTMLInputElement;
    if (input.files?.length) {
        void upload(input.files);
    }
    input.value = '';
}

const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    only: ['tournament'],
};

function saveCaption(photo: Photo, caption: string) {
    if ((photo.caption ?? '') === caption.trim()) {
        return;
    }
    router.patch(
        update.url(photo.id),
        { caption: caption.trim() || null },
        visitOptions,
    );
}

function setCover(photo: Photo) {
    router.patch(
        update.url(photo.id),
        { caption: photo.caption, is_cover: true },
        visitOptions,
    );
}

function remove(photo: Photo) {
    if (confirm('確定刪除這張照片？')) {
        router.delete(destroy.url(photo.id), visitOptions);
    }
}

function move(index: number, offset: number) {
    const ids = props.photos.map((p) => p.id);
    const target = index + offset;
    [ids[index], ids[target]] = [ids[target], ids[index]];
    router.patch(reorder.url(props.tournamentId), { ids }, visitOptions);
}
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-semibold">賽事相簿</h2>
            <p class="text-sm text-muted-foreground">
                JPG／PNG／WebP／HEIC，單張 15MB
                以內。上傳時會自動移除照片裡的拍攝位置等資訊。
            </p>
        </div>

        <div
            class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed p-8 text-center transition-colors"
            :class="dragging ? 'border-primary bg-primary/5' : ''"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <ImagePlus class="size-8 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">把照片拖曳到這裡，或</p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="uploading"
                @click="fileInput?.click()"
            >
                選擇照片
            </Button>
            <input
                ref="fileInput"
                type="file"
                multiple
                :accept="ACCEPT"
                class="hidden"
                @change="onPick"
            />
        </div>

        <ul v-if="queue.length" class="space-y-1 text-sm">
            <li
                v-for="(item, i) in queue"
                :key="i"
                class="flex items-center gap-2"
            >
                <span class="min-w-0 flex-1 truncate">{{ item.name }}</span>
                <span v-if="item.error" class="text-destructive">{{
                    item.error
                }}</span>
                <span v-else class="text-muted-foreground tabular-nums"
                    >{{ item.progress }}%</span
                >
            </li>
        </ul>

        <div
            v-if="photos.length"
            class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4"
        >
            <div
                v-for="(photo, index) in photos"
                :key="photo.id"
                class="overflow-hidden rounded-lg border bg-card"
            >
                <div class="relative aspect-square bg-muted">
                    <button
                        type="button"
                        class="block size-full cursor-zoom-in"
                        :aria-label="`放大檢視第 ${index + 1} 張照片`"
                        @click="viewing = index"
                    >
                        <img
                            :src="photo.thumb_url"
                            alt=""
                            class="size-full object-cover"
                        />
                    </button>
                    <span
                        v-if="photo.id === coverPhotoId"
                        class="pointer-events-none absolute top-2 left-2 rounded-full bg-amber-500 px-2 py-0.5 text-xs font-medium text-white"
                        >封面</span
                    >
                </div>
                <div class="space-y-2 p-2">
                    <input
                        :value="photo.caption ?? ''"
                        maxlength="100"
                        placeholder="圖說（選填）"
                        class="h-8 w-full rounded border bg-background px-2 text-sm"
                        @blur="
                            saveCaption(
                                photo,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                        @keydown.enter.prevent="
                            ($event.target as HTMLInputElement).blur()
                        "
                    />
                    <div class="flex items-center justify-between">
                        <div class="flex">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="index === 0"
                                aria-label="往前移"
                                @click="move(index, -1)"
                                ><ArrowLeft
                            /></Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="index === photos.length - 1"
                                aria-label="往後移"
                                @click="move(index, 1)"
                                ><ArrowRight
                            /></Button>
                        </div>
                        <div class="flex">
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7"
                                :disabled="photo.id === coverPhotoId"
                                aria-label="設為封面"
                                title="設為封面"
                                @click="setCover(photo)"
                                ><Star
                            /></Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7 hover:text-destructive"
                                aria-label="刪除照片"
                                @click="remove(photo)"
                                ><Trash2
                            /></Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <PhotoViewer
            v-model="viewing"
            :photos="photos"
            fallback-title="賽事照片"
        />
    </section>
</template>

<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Download, FilePlus, FileText, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    destroy,
    store,
    update,
} from '@/actions/App/Http/Controllers/TournamentDocumentController';
import { formatFileSize } from '@/lib/format';
import type { TournamentDocument } from '@/types';

/** 賽事相關文件：秩序冊、賽程表、成績公告等，預設不公開 */
const props = defineProps<{
    tournamentId: number;
    documents: TournamentDocument[];
}>();

const MAX_BYTES = 15 * 1024 * 1024;
const ACCEPT =
    '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.csv,.txt,.jpg,.jpeg,.png,.webp,.heic';

const dragging = ref(false);
const queue = ref<{ name: string; progress: number; error?: string }[]>([]);
const uploading = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);

const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    only: ['tournament'],
};

function uploadOne(file: File, index: number): Promise<void> {
    return new Promise((resolve) => {
        router.post(
            store.url(props.tournamentId),
            { document: file },
            {
                ...visitOptions,
                forceFormData: true,
                onProgress: (event) => {
                    queue.value[index].progress = event?.percentage ?? 0;
                },
                onError: (errors) => {
                    queue.value[index].error = errors.document ?? '上傳失敗';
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

function rename(doc: TournamentDocument, name: string) {
    const trimmed = name.trim();
    if (trimmed === '' || trimmed === doc.name) {
        return;
    }
    router.patch(update.url(doc.id), { name: trimmed }, visitOptions);
}

function togglePublic(doc: TournamentDocument) {
    router.patch(
        update.url(doc.id),
        { is_public: !doc.is_public },
        visitOptions,
    );
}

function remove(doc: TournamentDocument) {
    if (confirm(`確定刪除「${doc.name}」？`)) {
        router.delete(destroy.url(doc.id), visitOptions);
    }
}
</script>

<template>
    <section class="space-y-4">
        <div>
            <h2 class="text-lg font-semibold">相關文件</h2>
            <p class="text-sm text-muted-foreground">
                秩序冊、賽程表、成績公告等。PDF、Word、Excel、PowerPoint、CSV、文字檔或圖片，單檔
                15MB
                以內。預設只有你和共同編輯者看得到，打勾「公開」才會出現在賽事公開頁。
            </p>
        </div>

        <div
            class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed p-6 text-center transition-colors"
            :class="dragging ? 'border-primary bg-primary/5' : ''"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <FilePlus class="size-7 text-muted-foreground" />
            <p class="text-sm text-muted-foreground">把檔案拖曳到這裡，或</p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                :disabled="uploading"
                @click="fileInput?.click()"
            >
                選擇檔案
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

        <ul
            v-if="documents.length"
            class="divide-y overflow-hidden rounded-xl border bg-card"
        >
            <li
                v-for="doc in documents"
                :key="doc.id"
                class="flex flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2"
            >
                <FileText class="size-5 shrink-0 text-muted-foreground" />
                <input
                    :value="doc.name"
                    maxlength="200"
                    aria-label="檔名"
                    class="h-8 min-w-0 flex-1 basis-40 rounded border border-transparent bg-transparent px-2 text-sm hover:border-input focus:border-input"
                    @blur="
                        rename(doc, ($event.target as HTMLInputElement).value)
                    "
                    @keydown.enter.prevent="
                        ($event.target as HTMLInputElement).blur()
                    "
                />
                <span class="text-xs text-muted-foreground tabular-nums">{{
                    formatFileSize(doc.size)
                }}</span>
                <label
                    class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <input
                        type="checkbox"
                        :checked="doc.is_public"
                        @change="togglePublic(doc)"
                    />
                    公開
                </label>
                <div class="flex">
                    <Button variant="ghost" size="icon" class="size-8" as-child>
                        <a :href="doc.url" aria-label="下載" title="下載"
                            ><Download
                        /></a>
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        class="size-8 hover:text-destructive"
                        aria-label="刪除檔案"
                        @click="remove(doc)"
                        ><Trash2
                    /></Button>
                </div>
            </li>
        </ul>
    </section>
</template>

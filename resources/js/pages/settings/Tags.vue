<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check, Pencil, Trash2, X } from '@lucide/vue';
import { ref } from 'vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { destroy, edit, update } from '@/routes/tags';

type LibraryTag = { id: number; name: string; entries_count: number };

defineProps<{ tags: LibraryTag[] }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: '標籤庫', href: edit() }],
    },
});

const editingId = ref<number | null>(null);
const draft = ref('');
const error = ref<string | null>(null);

function startEdit(tag: LibraryTag) {
    editingId.value = tag.id;
    draft.value = tag.name;
    error.value = null;
}

function cancel() {
    editingId.value = null;
    error.value = null;
}

function save(tag: LibraryTag) {
    router.patch(
        update.url(tag.id),
        { name: draft.value },
        {
            preserveScroll: true,
            onSuccess: () => cancel(),
            onError: (errors) => (error.value = errors.name ?? '儲存失敗'),
        },
    );
}

function remove(tag: LibraryTag) {
    const usage =
        tag.entries_count > 0
            ? `，${tag.entries_count} 個參賽項目上的這個標籤也會一起拿掉`
            : '';
    if (!window.confirm(`確定刪除標籤「${tag.name}」嗎${usage}？`)) {
        return;
    }
    router.delete(destroy.url(tag.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="標籤庫" />

    <h1 class="sr-only">標籤庫</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="標籤庫"
            description="你在參賽項目上用過的標籤。改名會套用到所有用到它的項目；改成已經有的名稱會把兩個標籤合併。"
        />

        <p
            v-if="!tags.length"
            class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            還沒有標籤。在賽事的「參賽項目」加上標籤後，就會出現在這裡。
        </p>

        <ul v-else class="divide-y rounded-xl border">
            <li
                v-for="tag in tags"
                :key="tag.id"
                class="flex items-center gap-3 px-4 py-2.5"
            >
                <template v-if="editingId === tag.id">
                    <form
                        class="flex min-w-0 flex-1 items-center gap-2"
                        @submit.prevent="save(tag)"
                    >
                        <Input
                            v-model="draft"
                            maxlength="30"
                            class="h-8"
                            aria-label="標籤名稱"
                            autofocus
                            @keydown.esc="cancel"
                        />
                        <Button
                            type="submit"
                            size="icon"
                            class="size-8"
                            aria-label="儲存"
                            ><Check
                        /></Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            aria-label="取消"
                            @click="cancel"
                            ><X
                        /></Button>
                    </form>
                </template>
                <template v-else>
                    <span class="min-w-0 flex-1 truncate font-medium"
                        >#{{ tag.name }}</span
                    >
                    <span
                        class="shrink-0 text-sm text-muted-foreground tabular-nums"
                        >用在 {{ tag.entries_count }} 個項目</span
                    >
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8"
                        :aria-label="`重新命名 ${tag.name}`"
                        @click="startEdit(tag)"
                        ><Pencil
                    /></Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="size-8 hover:text-destructive"
                        :aria-label="`刪除 ${tag.name}`"
                        @click="remove(tag)"
                        ><Trash2
                    /></Button>
                </template>
                <p
                    v-if="editingId === tag.id && error"
                    class="basis-full text-sm text-destructive"
                >
                    {{ error }}
                </p>
            </li>
        </ul>
    </div>
</template>

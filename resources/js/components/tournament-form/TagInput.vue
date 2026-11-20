<script setup lang="ts">
import { X } from '@lucide/vue';
import { computed, ref, useId } from 'vue';

/**
 * 標籤輸入：打字後按 Enter（或逗號）加入；也可以從標籤庫的下拉選單直接挑。
 * 標籤庫是這位使用者用過的所有標籤，存檔時新的標籤會自動加進去。
 */
const props = defineProps<{
    library: string[];
    max?: number;
    label?: string;
}>();
const tags = defineModel<string[]>({ required: true });

const MAX_LENGTH = 30;
const listId = useId();
const draft = ref('');

const limit = computed(() => props.max ?? 10);
const full = computed(() => tags.value.length >= limit.value);
/** 標籤庫裡還沒加到這個項目的 */
const available = computed(() =>
    props.library.filter((name) => !tags.value.includes(name)),
);

function add(raw: string) {
    const name = raw.trim().slice(0, MAX_LENGTH);
    if (name !== '' && !tags.value.includes(name) && !full.value) {
        tags.value = [...tags.value, name];
    }
}

function commitDraft() {
    for (const part of draft.value.split(/[,，、]/)) {
        add(part);
    }
    draft.value = '';
}

function remove(name: string) {
    tags.value = tags.value.filter((tag) => tag !== name);
}

function pick(event: Event) {
    const select = event.target as HTMLSelectElement;
    add(select.value);
    select.value = '';
}

function onKeydown(event: KeyboardEvent) {
    if (event.isComposing) {
        return;
    }
    if (event.key === 'Enter' || event.key === ',' || event.key === '，') {
        event.preventDefault();
        commitDraft();
    } else if (
        event.key === 'Backspace' &&
        draft.value === '' &&
        tags.value.length
    ) {
        tags.value = tags.value.slice(0, -1);
    }
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-1.5">
        <span
            v-for="tag in tags"
            :key="tag"
            class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 text-sm"
        >
            {{ tag }}
            <button
                type="button"
                class="text-muted-foreground hover:text-destructive"
                :aria-label="`移除標籤 ${tag}`"
                @click="remove(tag)"
            >
                <X class="size-3.5" />
            </button>
        </span>
        <template v-if="!full">
            <input
                v-model="draft"
                :list="listId"
                :maxlength="MAX_LENGTH"
                :aria-label="label ?? '新增標籤'"
                placeholder="輸入標籤後按 Enter"
                class="h-8 min-w-36 flex-1 rounded-md border bg-background px-2 text-sm"
                @keydown="onKeydown"
                @blur="commitDraft"
            />
            <datalist :id="listId">
                <option v-for="name in available" :key="name" :value="name" />
            </datalist>
            <select
                v-if="available.length"
                class="h-8 rounded-md border bg-background px-2 text-sm text-muted-foreground"
                aria-label="從標籤庫加入"
                @change="pick"
            >
                <option value="">從標籤庫選…</option>
                <option v-for="name in available" :key="name" :value="name">
                    {{ name }}
                </option>
            </select>
        </template>
    </div>
</template>

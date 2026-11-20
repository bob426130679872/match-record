<script setup lang="ts">
import type { EntryForm } from './types';

/** 選這場對戰（或團體對決）屬於哪個參賽項目；沒有項目時不顯示 */
defineProps<{ entries: EntryForm[]; id: string }>();
const entryKey = defineModel<number | null>({ required: true });
</script>

<template>
    <select
        v-if="entries.length"
        :id="id"
        v-model="entryKey"
        class="h-9 w-full rounded-md border bg-background px-2 text-sm"
    >
        <option :value="null">（不指定項目）</option>
        <option v-for="entry in entries" :key="entry.key" :value="entry.key">
            {{ entry.name.trim() || '（未命名項目）' }}
        </option>
    </select>
</template>

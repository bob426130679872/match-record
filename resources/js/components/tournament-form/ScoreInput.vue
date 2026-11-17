<script setup lang="ts">
/** 大比分：我方 : 對方，0～4 的快速按鈕比打字好用 */
const ours = defineModel<number | null>('ours', { required: true });
const theirs = defineModel<number | null>('theirs', { required: true });

defineProps<{ max?: number; oursLabel?: string; theirsLabel?: string }>();
</script>

<template>
    <div class="flex items-center gap-2">
        <input
            v-model.number="ours"
            type="number"
            min="0"
            :max="max ?? 4"
            inputmode="numeric"
            :aria-label="oursLabel ?? '我方局數'"
            class="h-10 w-14 rounded-md border bg-background text-center text-lg font-semibold tabular-nums"
        />
        <span class="text-lg font-semibold">:</span>
        <input
            v-model.number="theirs"
            type="number"
            min="0"
            :max="max ?? 4"
            inputmode="numeric"
            :aria-label="theirsLabel ?? '對方局數'"
            class="h-10 w-14 rounded-md border bg-background text-center text-lg font-semibold tabular-nums"
        />
        <span
            v-if="ours !== null && theirs !== null && ours !== theirs"
            class="text-sm font-semibold"
            :class="ours > theirs ? 'text-emerald-600' : 'text-rose-600'"
            >{{ ours > theirs ? '勝' : '敗' }}</span
        >
    </div>
</template>

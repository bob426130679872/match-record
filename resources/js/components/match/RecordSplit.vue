<script setup lang="ts">
import { computed } from 'vue';

/** 單打、雙打的勝敗分開列，沒打的那種不顯示 */
const props = defineProps<{
    singles: { wins: number | null; losses: number | null };
    doubles: { wins: number | null; losses: number | null };
}>();

const rows = computed(() =>
    [
        { label: '單打', ...props.singles },
        { label: '雙打', ...props.doubles },
    ]
        .map((row) => ({
            label: row.label,
            wins: row.wins ?? 0,
            losses: row.losses ?? 0,
        }))
        .filter((row) => row.wins + row.losses > 0),
);
</script>

<template>
    <div v-if="rows.length" class="tabular-nums">
        <div v-for="row in rows" :key="row.label" class="whitespace-nowrap">
            <span class="mr-1 text-muted-foreground">{{ row.label }}</span>
            <span class="text-emerald-600">{{ row.wins }}勝</span>
            <span class="text-rose-600">{{ row.losses }}敗</span>
        </div>
    </div>
</template>

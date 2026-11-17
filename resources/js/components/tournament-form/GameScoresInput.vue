<script setup lang="ts">
import { computed, watch } from 'vue';
import type { GameRow } from './types';

const props = defineProps<{ totalGames: number }>();
const rows = defineModel<GameRow[]>({ required: true });

/** 局數跟著大比分走：增加時補空白列，減少時只刪掉空白的尾巴 */
watch(
    () => props.totalGames,
    (total) => {
        const next = [...rows.value];
        while (next.length < total) {
            next.push(['', '']);
        }
        while (
            next.length > total &&
            next.at(-1)![0] === '' &&
            next.at(-1)![1] === ''
        ) {
            next.pop();
        }
        rows.value = next;
    },
    { immediate: true },
);

const extra = computed(() => rows.value.length > props.totalGames);

function update(index: number, side: 0 | 1, value: string) {
    const next = rows.value.map((row) => [...row] as GameRow);
    next[index][side] = value;
    rows.value = next;
}

function removeRow(index: number) {
    rows.value = rows.value.filter((_, i) => i !== index);
}
</script>

<template>
    <div class="space-y-2">
        <div
            v-if="totalGames === 0 && rows.length === 0"
            class="text-sm text-muted-foreground"
        >
            先填大比分，就會出現每一局的欄位。
        </div>
        <div class="flex flex-wrap gap-2">
            <div
                v-for="(row, index) in rows"
                :key="index"
                class="flex items-center gap-1 rounded-md border px-2 py-1"
            >
                <span class="text-xs text-muted-foreground"
                    >第{{ index + 1 }}局</span
                >
                <input
                    :value="row[0]"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    :aria-label="`第 ${index + 1} 局我方得分`"
                    class="h-8 w-11 rounded border bg-background text-center tabular-nums"
                    @input="
                        update(
                            index,
                            0,
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <span>-</span>
                <input
                    :value="row[1]"
                    type="number"
                    min="0"
                    inputmode="numeric"
                    :aria-label="`第 ${index + 1} 局對方得分`"
                    class="h-8 w-11 rounded border bg-background text-center tabular-nums"
                    @input="
                        update(
                            index,
                            1,
                            ($event.target as HTMLInputElement).value,
                        )
                    "
                />
                <button
                    v-if="index >= totalGames"
                    type="button"
                    class="ml-1 text-xs text-muted-foreground hover:text-destructive"
                    @click="removeRow(index)"
                >
                    刪除
                </button>
            </div>
        </div>
        <p v-if="extra" class="text-xs text-amber-600">
            小分局數比大比分多，請刪掉多出來的局。
        </p>
    </div>
</template>

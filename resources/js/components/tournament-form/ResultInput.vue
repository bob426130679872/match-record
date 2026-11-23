<script setup lang="ts">
import { computed } from 'vue';
import ScoreInput from './ScoreInput.vue';
import type { MatchupForm } from './types';

/**
 * 大比分，或勾「比分不詳」後只選勝／敗（補登舊比賽常常只記得勝負）。
 * 大比分平手代表比賽沒打完，存成未完賽、不計勝負。
 */
const match = defineModel<MatchupForm>({ required: true });

const unfinished = computed(
    () =>
        !match.value.score_unknown &&
        match.value.our_games !== null &&
        match.value.our_games === match.value.their_games,
);

function toggleUnknown() {
    match.value.score_unknown = !match.value.score_unknown;
    if (match.value.score_unknown && match.value.won === null) {
        const { our_games: ours, their_games: theirs } = match.value;
        match.value.won =
            ours !== null && theirs !== null && ours !== theirs
                ? ours > theirs
                : null;
    }
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
        <div
            v-if="match.score_unknown"
            class="flex h-10 overflow-hidden rounded-md border"
            role="group"
            aria-label="勝負"
        >
            <button
                v-for="option in [
                    { value: true, label: '勝' },
                    { value: false, label: '敗' },
                ]"
                :key="option.label"
                type="button"
                class="px-4 text-sm font-semibold transition-colors"
                :class="
                    match.won === option.value
                        ? option.value
                            ? 'bg-emerald-600 text-white'
                            : 'bg-rose-600 text-white'
                        : 'hover:bg-muted'
                "
                :aria-pressed="match.won === option.value"
                @click="match.won = option.value"
            >
                {{ option.label }}
            </button>
        </div>
        <ScoreInput
            v-else
            v-model:ours="match.our_games"
            v-model:theirs="match.their_games"
        />
        <label
            class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
        >
            <input
                type="checkbox"
                :checked="match.score_unknown"
                @change="toggleUnknown"
            />
            比分不詳
        </label>
        <span v-if="unfinished" class="text-xs text-muted-foreground"
            >平手：記為未完賽，不計勝負</span
        >
    </div>
</template>

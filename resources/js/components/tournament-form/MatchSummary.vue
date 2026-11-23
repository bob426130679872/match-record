<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import WinLossBadge from '@/components/match/WinLossBadge.vue';
import DragHandle from './DragHandle.vue';
import { useTournamentOwner } from './useTournamentOwner';
import {
    isBlankRubber,
    matchWon,
    opponentText,
    ourSideText,
    type MatchupForm,
} from './types';

/** 收合時的一列：勝負、標題、類型、雙方選手、大比分；整列點了就展開 */
const props = defineProps<{
    match: MatchupForm;
    label: string;
    hasError?: boolean;
    /** 團體賽的點：整點留白會存成「沒有紀錄」 */
    rubber?: boolean;
}>();

const emit = defineEmits<{ expand: [] }>();

const owner = useTournamentOwner();
const ownerName = computed(() => owner.value.name);
const ours = computed(
    () => ourSideText(props.match, ownerName.value) || '（未填）',
);
const theirs = computed(() => opponentText(props.match) || '（未填）');
const unrecorded = computed(() => props.rubber && isBlankRubber(props.match));
const hasScore = computed(
    () => props.match.our_games !== null && props.match.their_games !== null,
);
</script>

<template>
    <div
        class="flex items-center gap-1 rounded-lg border bg-background pl-1 text-sm transition-colors hover:bg-muted/50"
        :class="{ 'border-destructive': hasError }"
    >
        <DragHandle />
        <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-3 py-2 pr-3 text-left"
            aria-expanded="false"
            @click="emit('expand')"
        >
            <WinLossBadge :won="matchWon(match)" />
            <span class="shrink-0 font-medium">{{ label }}</span>
            <span
                class="shrink-0 rounded bg-muted px-1.5 py-0.5 text-xs text-muted-foreground"
                >{{ match.format === 'doubles' ? '雙打' : '單打' }}</span
            >
            <span
                v-if="match.stage"
                class="hidden shrink-0 text-xs text-muted-foreground sm:inline"
                >{{ match.stage }}</span
            >
            <span class="min-w-0 flex-1 truncate">
                {{ ours }}
                <span class="text-muted-foreground">vs</span>
                {{ theirs }}
            </span>
            <span
                v-if="unrecorded"
                class="shrink-0 text-xs text-muted-foreground"
                >沒有紀錄</span
            >
            <span
                v-else-if="match.score_unknown"
                class="shrink-0 text-xs text-muted-foreground"
                >比分不詳</span
            >
            <span
                v-else-if="hasScore && match.our_games === match.their_games"
                class="shrink-0 font-semibold tabular-nums"
                ><span class="mr-1.5 text-xs font-normal text-muted-foreground"
                    >未完賽</span
                >{{ match.our_games }} : {{ match.their_games }}</span
            >
            <span v-else class="shrink-0 font-semibold tabular-nums">{{
                hasScore ? `${match.our_games} : ${match.their_games}` : '— : —'
            }}</span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
        </button>
    </div>
</template>

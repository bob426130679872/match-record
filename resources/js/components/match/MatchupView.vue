<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { gameScoresText } from '@/lib/format';
import type { Matchup } from '@/types';
import WinLossBadge from './WinLossBadge.vue';

/**
 * 一場對戰：平常只顯示一列（勝負、點次、類型、雙方、大比分），
 * 有打法、逐局小分或筆記時，點一下展開看詳細。
 */
const props = defineProps<{ matchup: Matchup; ownerName: string }>();

const open = ref(false);

/** 打法標籤：單打一組；雙打有第二位對手的打法時，分兩組並標上名字 */
const styleGroups = computed(() => {
    const m = props.matchup;
    if (m.second_play_style_labels.length === 0) {
        return m.play_style_labels.length
            ? [{ name: '', labels: m.play_style_labels }]
            : [];
    }
    const names = (m.opponent_name ?? '').split(' / ');
    return [
        { name: names[0] || '對手 1', labels: m.play_style_labels },
        { name: names[1] || '對手 2', labels: m.second_play_style_labels },
    ].filter((g) => g.labels.length > 0);
});

const hasDetails = computed(
    () =>
        styleGroups.value.length > 0 ||
        props.matchup.game_scores.length > 0 ||
        !!props.matchup.notes,
);

/** 團體賽整點都沒記到 */
const unrecorded = computed(
    () =>
        props.matchup.won === null &&
        props.matchup.opponent_name === null &&
        !props.matchup.teammates &&
        !hasDetails.value,
);
</script>

<template>
    <div>
        <component
            :is="hasDetails ? 'button' : 'div'"
            :type="hasDetails ? 'button' : undefined"
            class="flex w-full items-center gap-3 text-left"
            :class="{ 'group cursor-pointer': hasDetails }"
            :aria-expanded="hasDetails ? open : undefined"
            @click="hasDetails && (open = !open)"
        >
            <WinLossBadge :won="matchup.won" />
            <div
                class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-0.5"
            >
                <span
                    v-if="matchup.rubber_no"
                    class="text-sm font-medium text-muted-foreground"
                    >第 {{ matchup.rubber_no }} 點</span
                >
                <Badge variant="outline">{{ matchup.format_label }}</Badge>
                <span
                    v-if="matchup.stage"
                    class="text-sm text-muted-foreground"
                    >{{ matchup.stage }}</span
                >
                <span v-if="unrecorded" class="text-sm text-muted-foreground"
                    >沒有紀錄</span
                >
                <span v-else class="min-w-0 basis-full sm:basis-auto">
                    <span class="font-medium">
                        <template v-if="matchup.involves_owner">
                            {{ ownerName
                            }}<template v-if="matchup.teammates">
                                / {{ matchup.teammates }}</template
                            >
                        </template>
                        <template v-else-if="matchup.teammates">{{
                            matchup.teammates
                        }}</template>
                        <span v-else class="font-normal text-muted-foreground"
                            >（未記錄）</span
                        >
                    </span>
                    <span class="text-muted-foreground"> vs </span>
                    <span v-if="matchup.opponent_name" class="font-medium">{{
                        matchup.opponent_name
                    }}</span>
                    <span v-else class="text-muted-foreground">（未記錄）</span>
                </span>
            </div>
            <span v-if="unrecorded" class="shrink-0" />
            <span
                v-else-if="matchup.our_games === null && matchup.won === null"
                class="shrink-0 text-xs text-muted-foreground"
                >勝負未記錄</span
            >
            <span
                v-else-if="matchup.our_games === null"
                class="shrink-0 text-xs text-muted-foreground"
                >比分不詳</span
            >
            <span v-else class="flex shrink-0 items-baseline gap-1.5">
                <span
                    v-if="matchup.won === null"
                    class="text-xs text-muted-foreground"
                    >未完賽</span
                >
                <span class="text-lg font-semibold tabular-nums"
                    >{{ matchup.our_games }} : {{ matchup.their_games }}</span
                >
            </span>
            <ChevronDown
                v-if="hasDetails"
                class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:text-foreground"
                :class="{ 'rotate-180': open }"
            />
            <span v-else class="size-4 shrink-0" />
        </component>

        <div v-if="open" class="mt-3 space-y-2 pl-9">
            <div
                v-for="group in styleGroups"
                :key="group.name"
                class="flex flex-wrap items-center gap-1"
            >
                <span
                    v-if="group.name"
                    class="mr-1 text-sm text-muted-foreground"
                    >{{ group.name }}</span
                >
                <Badge
                    v-for="label in group.labels"
                    :key="label"
                    variant="secondary"
                    >{{ label }}</Badge
                >
            </div>
            <div
                v-if="matchup.game_scores.length"
                class="text-sm text-muted-foreground tabular-nums"
            >
                逐局：{{ gameScoresText(matchup.game_scores) }}
            </div>
            <p
                v-if="matchup.notes"
                class="text-sm whitespace-pre-line text-foreground/80"
            >
                {{ matchup.notes }}
            </p>
        </div>
    </div>
</template>

<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { gameScoresText } from '@/lib/format';
import type { Matchup } from '@/types';
import WinLossBadge from './WinLossBadge.vue';

defineProps<{ matchup: Matchup; ownerName: string }>();
</script>

<template>
    <div class="flex gap-3">
        <WinLossBadge :won="matchup.won" />
        <div class="min-w-0 flex-1 space-y-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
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
            </div>
            <div class="flex flex-wrap items-baseline gap-x-2">
                <span class="font-medium">
                    <template v-if="matchup.involves_owner">
                        {{ ownerName
                        }}<template v-if="matchup.teammates">
                            / {{ matchup.teammates }}</template
                        >
                    </template>
                    <template v-else>{{ matchup.teammates }}</template>
                </span>
                <span class="text-muted-foreground">vs</span>
                <span class="font-medium">{{ matchup.opponent_name }}</span>
                <span class="ml-auto text-lg font-semibold tabular-nums"
                    >{{ matchup.our_games }} : {{ matchup.their_games }}</span
                >
            </div>
            <div
                v-if="matchup.play_style_labels.length"
                class="flex flex-wrap gap-1"
            >
                <Badge
                    v-for="label in matchup.play_style_labels"
                    :key="label"
                    variant="secondary"
                    >{{ label }}</Badge
                >
            </div>
            <div
                v-if="matchup.game_scores.length"
                class="text-sm text-muted-foreground tabular-nums"
            >
                {{ gameScoresText(matchup.game_scores) }}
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

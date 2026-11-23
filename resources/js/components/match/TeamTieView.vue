<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { computed, ref } from 'vue';
import type { Matchup, TeamTie } from '@/types';
import MatchupView from './MatchupView.vue';
import WinLossBadge from './WinLossBadge.vue';

/** 團體對決：平常只顯示一列，點開才看到備註與各點 */
const props = defineProps<{ tie: TeamTie; ownerName: string }>();

const open = ref(false);

const MAX_RUBBERS = 9;

/**
 * 從第 1 點排到最後一點，中間沒記到的點次補一列「沒有紀錄」。
 * 最後一點取有記錄的最大點次與總點數（我方＋對方）較大者，例如 3:2 就排到第 5 點。
 */
const slots = computed<{ no: number; rubber: Matchup | null }[]>(() => {
    const byNo = new Map<number, Matchup>();
    const extra: Matchup[] = [];
    for (const rubber of props.tie.rubbers) {
        if (rubber.rubber_no === null || byNo.has(rubber.rubber_no)) {
            extra.push(rubber);
        } else {
            byNo.set(rubber.rubber_no, rubber);
        }
    }
    const last = Math.min(
        MAX_RUBBERS,
        Math.max(
            0,
            ...byNo.keys(),
            props.tie.our_points + props.tie.their_points,
        ),
    );
    const list = Array.from({ length: last }, (_, i) => ({
        no: i + 1,
        rubber: byNo.get(i + 1) ?? null,
    }));
    // 超過 9 點或沒有點次的資料不會發生，保險起見照樣列出
    for (const [no, rubber] of byNo) {
        if (no > last) {
            list.push({ no, rubber });
        }
    }
    return [
        ...list,
        ...extra.map((rubber) => ({ no: rubber.rubber_no ?? 0, rubber })),
    ];
});
</script>

<template>
    <div class="rounded-xl border bg-card">
        <button
            type="button"
            class="group flex w-full items-center gap-3 p-4 text-left"
            :aria-expanded="open"
            @click="open = !open"
        >
            <WinLossBadge :won="tie.won" />
            <div class="min-w-0 flex-1">
                <div class="font-semibold">vs {{ tie.opponent_team }}</div>
                <div class="text-sm text-muted-foreground">
                    <template v-if="tie.stage">{{ tie.stage }} · </template
                    >{{ slots.length }} 點
                </div>
            </div>
            <div class="text-xl font-semibold tabular-nums">
                {{ tie.our_points }} : {{ tie.their_points }}
            </div>
            <ChevronDown
                class="size-4 shrink-0 text-muted-foreground transition-transform group-hover:text-foreground"
                :class="{ 'rotate-180': open }"
            />
        </button>
        <template v-if="open">
            <p
                v-if="tie.opponent_roster.length"
                class="border-t px-4 py-3 text-sm text-muted-foreground"
            >
                對手名單：{{ tie.opponent_roster.join('、') }}
            </p>
            <p
                v-if="tie.notes"
                class="border-t px-4 py-3 text-sm whitespace-pre-line text-foreground/80"
            >
                {{ tie.notes }}
            </p>
            <div v-if="slots.length" class="divide-y border-t">
                <div
                    v-for="slot in slots"
                    :key="slot.rubber ? `r${slot.rubber.id}` : `n${slot.no}`"
                    class="px-4 py-3"
                >
                    <MatchupView
                        v-if="slot.rubber"
                        :matchup="slot.rubber"
                        :owner-name="ownerName"
                    />
                    <div v-else class="flex items-center gap-3">
                        <WinLossBadge :won="null" />
                        <span class="text-sm font-medium text-muted-foreground"
                            >第 {{ slot.no }} 點</span
                        >
                        <span class="text-sm text-muted-foreground"
                            >沒有紀錄</span
                        >
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>

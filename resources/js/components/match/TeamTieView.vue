<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';
import type { TeamTie } from '@/types';
import MatchupView from './MatchupView.vue';
import WinLossBadge from './WinLossBadge.vue';

/** 團體對決：平常只顯示一列，點開才看到備註與各點 */
defineProps<{ tie: TeamTie; ownerName: string }>();

const open = ref(false);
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
                    >{{ tie.rubbers.length }} 點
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
                v-if="tie.notes"
                class="border-t px-4 py-3 text-sm whitespace-pre-line text-foreground/80"
            >
                {{ tie.notes }}
            </p>
            <div v-if="tie.rubbers.length" class="divide-y border-t">
                <div
                    v-for="rubber in tie.rubbers"
                    :key="rubber.id"
                    class="px-4 py-3"
                >
                    <MatchupView :matchup="rubber" :owner-name="ownerName" />
                </div>
            </div>
        </template>
    </div>
</template>

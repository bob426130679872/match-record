<script setup lang="ts">
import type { TeamTie } from '@/types';
import MatchupView from './MatchupView.vue';
import WinLossBadge from './WinLossBadge.vue';

defineProps<{ tie: TeamTie; ownerName: string }>();
</script>

<template>
    <div class="rounded-xl border bg-card">
        <div class="flex items-center gap-3 border-b p-4">
            <WinLossBadge :won="tie.won" />
            <div class="min-w-0 flex-1">
                <div class="font-semibold">vs {{ tie.opponent_team }}</div>
                <div v-if="tie.stage" class="text-sm text-muted-foreground">
                    {{ tie.stage }}
                </div>
            </div>
            <div class="text-xl font-semibold tabular-nums">
                {{ tie.our_points }} : {{ tie.their_points }}
            </div>
        </div>
        <p
            v-if="tie.notes"
            class="border-b px-4 py-3 text-sm whitespace-pre-line text-foreground/80"
        >
            {{ tie.notes }}
        </p>
        <div v-if="tie.rubbers.length" class="divide-y">
            <div v-for="rubber in tie.rubbers" :key="rubber.id" class="p-4">
                <MatchupView :matchup="rubber" :owner-name="ownerName" />
            </div>
        </div>
    </div>
</template>

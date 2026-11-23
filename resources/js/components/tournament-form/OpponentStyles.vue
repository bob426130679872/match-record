<script setup lang="ts">
import { Label } from '@/components/ui/label';
import type { PlayStyleOptions } from '@/types';
import OpponentStyleInput from './OpponentStyleInput.vue';
import type { MatchupForm } from './types';

/** 對手打法：單打一組；雙打兩位對手各一組，標題帶上已填的名字 */
defineProps<{ options: PlayStyleOptions }>();
const match = defineModel<MatchupForm>({ required: true });

function opponentLabel(index: 0 | 1): string {
    const name = match.value.opponents[index].trim();
    return `對手 ${index + 1}${name ? `（${name}）` : ''}打法`;
}
</script>

<template>
    <div v-if="match.format === 'doubles'" class="grid gap-4">
        <div class="grid gap-2">
            <Label>{{ opponentLabel(0) }}</Label>
            <OpponentStyleInput v-model="match.style" :options="options" />
        </div>
        <div class="grid gap-2">
            <Label>{{ opponentLabel(1) }}</Label>
            <OpponentStyleInput
                v-model="match.second_style"
                :options="options"
            />
        </div>
    </div>
    <div v-else class="grid gap-2">
        <Label>對手打法</Label>
        <OpponentStyleInput v-model="match.style" :options="options" />
    </div>
</template>

<script setup lang="ts">
import { ChevronDown, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';
import GameScoresInput from './GameScoresInput.vue';
import PlayStyleTags from './PlayStyleTags.vue';
import ScoreInput from './ScoreInput.vue';
import { STAGE_SUGGESTIONS, type MatchupForm } from './types';

/** 個人賽的一場（團體賽各點用 RubberRow） */
const props = defineProps<{
    title: string;
    formats: Option[];
    playStyles: Option[];
    errors: Record<string, string>;
    errorPrefix: string;
}>();

const emit = defineEmits<{ remove: [] }>();
const matchup = defineModel<MatchupForm>({ required: true });

const id = (field: string) => `${props.errorPrefix}.${field}`;
const error = (field: string) => props.errors[id(field)];

const totalGames = computed(
    () => (matchup.value.our_games ?? 0) + (matchup.value.their_games ?? 0),
);

const showScores = ref(matchup.value.game_scores.length > 0);
</script>

<template>
    <div class="space-y-4 rounded-lg border bg-background p-4">
        <div class="flex items-center justify-between gap-2">
            <div class="font-medium">{{ title }}</div>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="text-muted-foreground hover:text-destructive"
                @click="emit('remove')"
            >
                <Trash2 /> 移除
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label>對戰類型</Label>
                <div class="flex gap-2">
                    <Button
                        v-for="format in formats"
                        :key="format.value"
                        type="button"
                        size="sm"
                        :variant="
                            matchup.format === format.value
                                ? 'default'
                                : 'outline'
                        "
                        @click="
                            matchup.format =
                                format.value as MatchupForm['format']
                        "
                    >
                        {{ format.label }}
                    </Button>
                </div>
            </div>
            <div class="grid gap-2">
                <Label :for="id('stage')">賽程階段（選填）</Label>
                <Input
                    :id="id('stage')"
                    v-model="matchup.stage"
                    list="stage-suggestions"
                    placeholder="例如：八強"
                />
                <InputError :message="error('stage')" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div v-if="matchup.format === 'doubles'" class="grid gap-2">
                <Label :for="id('teammates')">雙打搭檔</Label>
                <Input
                    :id="id('teammates')"
                    v-model="matchup.teammates"
                    placeholder="姓名"
                />
                <InputError :message="error('teammates')" />
            </div>
            <div class="grid gap-2">
                <Label :for="id('opponent_name')">對手姓名／暱稱</Label>
                <Input
                    :id="id('opponent_name')"
                    v-model="matchup.opponent_name"
                    required
                    :placeholder="
                        matchup.format === 'doubles'
                            ? '例如：王小明 / 李大華'
                            : '例如：王小明'
                    "
                />
                <InputError :message="error('opponent_name')" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label>對手打法（可複選）</Label>
            <PlayStyleTags
                v-model="matchup.play_styles"
                :options="playStyles"
            />
        </div>

        <div class="grid gap-2">
            <Label>大比分（局數）</Label>
            <ScoreInput
                v-model:ours="matchup.our_games"
                v-model:theirs="matchup.their_games"
            />
            <InputError :message="error('our_games') ?? error('their_games')" />
        </div>

        <div>
            <button
                type="button"
                class="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                @click="showScores = !showScores"
            >
                <ChevronDown
                    class="size-4 transition-transform"
                    :class="{ 'rotate-180': showScores }"
                />
                逐局小分（選填）
            </button>
            <div v-if="showScores" class="mt-2">
                <GameScoresInput
                    v-model="matchup.game_scores"
                    :total-games="totalGames"
                />
            </div>
        </div>

        <div class="grid gap-2">
            <Label :for="id('notes')">戰術筆記（選填）</Label>
            <textarea
                :id="id('notes')"
                v-model="matchup.notes"
                rows="2"
                class="rounded-md border bg-background px-3 py-2 text-sm"
                placeholder="臨場應對、關鍵球檢討"
            />
            <InputError :message="error('notes')" />
        </div>
    </div>
</template>

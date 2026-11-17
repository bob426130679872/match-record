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

const props = defineProps<{
    /** individual：個人賽一場；rubber：團體賽的一點 */
    mode: 'individual' | 'rubber';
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

const teammateLabel = computed(() => {
    if (props.mode === 'rubber' && !matchup.value.involves_owner) {
        return matchup.value.format === 'doubles'
            ? '我方出賽選手（兩位）'
            : '我方出賽選手';
    }
    return '雙打搭檔';
});

const showTeammates = computed(
    () =>
        matchup.value.format === 'doubles' ||
        (props.mode === 'rubber' && !matchup.value.involves_owner),
);
</script>

<template>
    <div class="space-y-4 rounded-lg border bg-background p-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-medium">
                <template v-if="mode === 'rubber'">
                    第
                    <select
                        v-model.number="matchup.rubber_no"
                        class="h-8 rounded-md border bg-background px-2"
                        aria-label="點次"
                    >
                        <option v-for="n in 9" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select>
                    點
                </template>
                <template v-else>{{ title }}</template>
            </div>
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
        <InputError :message="error('rubber_no')" />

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
            <div v-if="mode === 'individual'" class="grid gap-2">
                <Label :for="id('stage')">賽程階段（選填）</Label>
                <Input
                    :id="id('stage')"
                    v-model="matchup.stage"
                    list="stage-suggestions"
                    placeholder="例如：八強"
                />
                <InputError :message="error('stage')" />
            </div>
            <div v-else class="flex items-end">
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="matchup.involves_owner"
                        type="checkbox"
                        class="size-4"
                    />
                    這一點是我出賽
                </label>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div v-if="showTeammates" class="grid gap-2">
                <Label :for="id('teammates')">{{ teammateLabel }}</Label>
                <Input
                    :id="id('teammates')"
                    v-model="matchup.teammates"
                    :placeholder="
                        matchup.format === 'doubles' && !matchup.involves_owner
                            ? '例如：陳大文 / 林志強'
                            : '姓名'
                    "
                />
                <InputError :message="error('teammates')" />
            </div>
            <div class="grid gap-2">
                <Label :for="id('opponent_name')">{{
                    mode === 'rubber' ? '對方出賽選手' : '對手姓名／暱稱'
                }}</Label>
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
            <Label :for="id('notes')">{{
                mode === 'rubber' ? '該點筆記（選填）' : '戰術筆記（選填）'
            }}</Label>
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

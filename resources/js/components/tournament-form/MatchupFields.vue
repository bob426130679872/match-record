<script setup lang="ts">
import { ChevronDown, ChevronUp, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option, PlayStyleOptions } from '@/types';
import DragHandle from './DragHandle.vue';
import GameScoresInput from './GameScoresInput.vue';
import EntrySelect from './EntrySelect.vue';
import MatchSummary from './MatchSummary.vue';
import NamePairInput from './NamePairInput.vue';
import OpponentStyles from './OpponentStyles.vue';
import PlayerPicker from './PlayerPicker.vue';
import ResultInput from './ResultInput.vue';
import { type MatchupForm, type EntryForm } from './types';
import { useExpandOnError } from './useExpandOnError';
import { useTournamentOwner } from './useTournamentOwner';

/** 個人賽的一場（團體賽各點用 RubberRow） */
const props = defineProps<{
    entries: EntryForm[];
    title: string;
    formats: Option[];
    playStyles: PlayStyleOptions;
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

const owner = useTournamentOwner();
const ownerName = computed(() => owner.value.name);

const hasError = useExpandOnError(
    () => props.errors,
    () => props.errorPrefix,
    () => (matchup.value.expanded = true),
);
</script>

<template>
    <MatchSummary
        v-if="!matchup.expanded"
        :match="matchup"
        :label="title"
        :has-error="hasError"
        @expand="matchup.expanded = true"
    />
    <div v-else class="space-y-4 rounded-lg border bg-background p-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1 font-medium">
                <DragHandle />{{ title }}
            </div>
            <div class="flex gap-1">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground hover:text-destructive"
                    @click="emit('remove')"
                >
                    <Trash2 /> 移除
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :aria-expanded="true"
                    @click="matchup.expanded = false"
                >
                    <ChevronUp /> 收合
                </Button>
            </div>
        </div>

        <div v-if="entries.length" class="grid gap-2 sm:w-1/2 sm:pr-2">
            <Label :for="id('entry_key')">參賽項目</Label>
            <EntrySelect
                :id="id('entry_key')"
                v-model="matchup.entry_key"
                :entries="entries"
            />
            <InputError :message="error('entry_key')" />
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
                <Label :for="id('teammates')">{{
                    owner.isMe
                        ? '我方（你和搭檔）'
                        : `我方（${ownerName}和搭檔）`
                }}</Label>
                <div class="flex items-center gap-2">
                    <span class="shrink-0 text-sm">{{ ownerName }} /</span>
                    <PlayerPicker
                        :id="id('teammates')"
                        v-model="matchup.partners[0]"
                        class="flex-1"
                        required
                        placeholder="搭檔姓名"
                        aria-label="搭檔"
                    />
                </div>
                <InputError :message="error('teammates')" />
            </div>
            <div class="grid gap-2">
                <Label :for="id('opponent_name')">{{
                    matchup.format === 'doubles'
                        ? '對手（兩位）'
                        : '對手姓名／暱稱'
                }}</Label>
                <NamePairInput
                    v-if="matchup.format === 'doubles'"
                    :id="id('opponent_name')"
                    v-model="matchup.opponents"
                    label="對手"
                    :placeholders="['例如：王小明', '例如：李大華']"
                    required
                />
                <Input
                    v-else
                    :id="id('opponent_name')"
                    v-model="matchup.opponents[0]"
                    required
                    placeholder="例如：王小明"
                />
                <InputError :message="error('opponent_name')" />
            </div>
        </div>

        <OpponentStyles v-model="matchup" :options="playStyles" />

        <div class="grid gap-2">
            <Label>大比分（局數）</Label>
            <ResultInput v-model="matchup" />
            <InputError
                :message="
                    error('our_games') ?? error('their_games') ?? error('won')
                "
            />
        </div>

        <div v-if="!matchup.score_unknown">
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

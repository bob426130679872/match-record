<script setup lang="ts">
import { ChevronDown, ChevronUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option, PlayStyleOptions } from '@/types';
import DragHandle from './DragHandle.vue';
import GameScoresInput from './GameScoresInput.vue';
import MatchSummary from './MatchSummary.vue';
import NamePairInput from './NamePairInput.vue';
import OpponentStyles from './OpponentStyles.vue';
import PlayerPicker from './PlayerPicker.vue';
import ResultInput from './ResultInput.vue';
import { styleIsEmpty, type MatchupForm } from './types';
import { useExpandOnError } from './useExpandOnError';
import { useTournamentOwner } from './useTournamentOwner';

/**
 * 團體賽的一點：第一列是類型與大比分，第二列是雙方選手，
 * 點次、打法、逐局小分、筆記收在「詳細」裡。
 */
const props = defineProps<{
    formats: Option[];
    playStyles: PlayStyleOptions;
    errors: Record<string, string>;
    errorPrefix: string;
    /** 這場團體對決的對手名單 */
    opponentRoster?: string[];
}>();

const rubber = defineModel<MatchupForm>({ required: true });

/** 改點次交給上層處理（和別點撞號時互換） */
const emit = defineEmits<{ renumber: [number] }>();

const owner = useTournamentOwner();
const ownerName = computed(() => owner.value.name);

const id = (field: string) => `${props.errorPrefix}.${field}`;
const error = (field: string) => props.errors[id(field)];

const hasDetails = () =>
    !styleIsEmpty(rubber.value.style) ||
    !styleIsEmpty(rubber.value.second_style) ||
    rubber.value.game_scores.some(([a, b]) => a !== '' || b !== '') ||
    rubber.value.notes.trim() !== '';

const showDetails = ref(hasDetails());

const detailError = computed(
    () =>
        error('notes') ??
        Object.keys(props.errors).find(
            (key) =>
                [
                    'opponent_hand',
                    'opponent_grip',
                    'opponent_forehand',
                    'opponent_backhand',
                ].some(
                    (field) =>
                        key === `${props.errorPrefix}.${field}` ||
                        key === `${props.errorPrefix}.second_${field}`,
                ) || key.startsWith(`${props.errorPrefix}.game_scores`),
        ),
);

const totalGames = computed(
    () => (rubber.value.our_games ?? 0) + (rubber.value.their_games ?? 0),
);

/** 本人出賽的單打不需要再填人名 */
const ownerSinglesOnly = computed(
    () => rubber.value.involves_owner && rubber.value.format === 'singles',
);

const hasError = useExpandOnError(
    () => props.errors,
    () => props.errorPrefix,
    () => (rubber.value.expanded = true),
);
</script>

<template>
    <MatchSummary
        v-if="!rubber.expanded"
        :match="rubber"
        rubber
        :label="`第 ${rubber.rubber_no} 點`"
        :has-error="hasError"
        @expand="rubber.expanded = true"
    />
    <div v-else class="rounded-lg border bg-background p-3">
        <div class="flex flex-wrap items-end gap-x-4 gap-y-3">
            <div class="flex items-center gap-1 self-center">
                <DragHandle />
                <label class="inline-flex items-center gap-1 font-semibold">
                    第
                    <select
                        :id="id('rubber_no')"
                        :value="rubber.rubber_no"
                        aria-label="點次"
                        class="h-8 rounded-md border bg-background px-1 font-semibold tabular-nums"
                        @change="
                            emit(
                                'renumber',
                                Number(
                                    ($event.target as HTMLSelectElement).value,
                                ),
                            )
                        "
                    >
                        <option v-for="n in 9" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select>
                    點
                </label>
            </div>

            <div class="grid gap-1">
                <span class="text-xs text-muted-foreground">類型</span>
                <div class="flex h-9 overflow-hidden rounded-md border">
                    <button
                        v-for="format in formats"
                        :key="format.value"
                        type="button"
                        class="px-3 text-sm transition-colors"
                        :class="
                            rubber.format === format.value
                                ? 'bg-primary text-primary-foreground'
                                : 'hover:bg-muted'
                        "
                        @click="
                            rubber.format =
                                format.value as MatchupForm['format']
                        "
                    >
                        {{ format.label }}
                    </button>
                </div>
            </div>

            <div class="grid gap-1">
                <span class="text-xs text-muted-foreground">大比分</span>
                <ResultInput v-model="rubber" />
            </div>

            <div class="ml-auto flex items-end gap-1">
                <button
                    type="button"
                    class="inline-flex h-10 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:bg-muted hover:text-foreground"
                    :aria-expanded="showDetails"
                    @click="showDetails = !showDetails"
                >
                    詳細
                    <ChevronDown
                        class="size-4 transition-transform"
                        :class="{ 'rotate-180': showDetails }"
                    />
                </button>
                <button
                    type="button"
                    class="inline-flex h-10 items-center gap-1 rounded-md px-2 text-sm text-muted-foreground hover:bg-muted hover:text-foreground"
                    @click="rubber.expanded = false"
                >
                    <ChevronUp class="size-4" /> 收合
                </button>
            </div>
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div class="grid min-w-0 gap-1">
                <div class="flex items-center justify-between gap-2">
                    <Label
                        :for="id('teammates')"
                        class="text-xs font-normal text-muted-foreground"
                        >我方選手</Label
                    >
                    <label class="flex items-center gap-1 text-xs">
                        <input
                            v-model="rubber.involves_owner"
                            type="checkbox"
                            class="size-3.5"
                        />
                        {{ owner.isMe ? '我有出賽' : `${ownerName}有出賽` }}
                    </label>
                </div>
                <div
                    v-if="ownerSinglesOnly"
                    class="flex h-9 items-center rounded-md border bg-muted/50 px-3 text-sm"
                >
                    {{ ownerName }}
                </div>
                <div
                    v-else-if="rubber.involves_owner"
                    class="flex items-center gap-2"
                >
                    <span class="shrink-0 text-sm">{{ ownerName }} /</span>
                    <PlayerPicker
                        :id="id('teammates')"
                        v-model="rubber.partners[0]"
                        class="flex-1"
                        input-class="h-9"
                        placeholder="搭檔姓名"
                        aria-label="搭檔"
                    />
                </div>
                <NamePairInput
                    v-else-if="rubber.format === 'doubles'"
                    :id="id('teammates')"
                    v-model="rubber.partners"
                    label="我方選手"
                    input-class="h-9"
                    :placeholders="['隊友 1', '隊友 2']"
                    from-roster
                />
                <PlayerPicker
                    v-else
                    :id="id('teammates')"
                    v-model="rubber.partners[0]"
                    input-class="h-9"
                    placeholder="隊友姓名"
                    aria-label="我方選手"
                />
                <InputError :message="error('teammates')" />
            </div>

            <div class="grid min-w-0 gap-1">
                <Label
                    :for="id('opponent_name')"
                    class="text-xs font-normal text-muted-foreground"
                    >對方選手</Label
                >
                <NamePairInput
                    v-if="rubber.format === 'doubles'"
                    :id="id('opponent_name')"
                    v-model="rubber.opponents"
                    label="對方選手"
                    input-class="h-9"
                    :placeholders="['對手 1', '對手 2']"
                    :roster="opponentRoster"
                />
                <PlayerPicker
                    v-else
                    :id="id('opponent_name')"
                    v-model="rubber.opponents[0]"
                    input-class="h-9"
                    placeholder="對手姓名"
                    aria-label="對方選手"
                    :names="opponentRoster ?? []"
                />
                <InputError :message="error('opponent_name')" />
            </div>
        </div>

        <InputError
            class="mt-2"
            :message="
                error('our_games') ?? error('their_games') ?? error('won')
            "
        />
        <InputError
            v-if="!showDetails && detailError"
            class="mt-2"
            message="詳細資料有欄位需要修正，請展開檢查。"
        />

        <InputError class="mt-2" :message="error('rubber_no')" />

        <div v-if="showDetails" class="mt-4 space-y-4 border-t pt-4">
            <OpponentStyles v-model="rubber" :options="playStyles" />

            <div v-if="!rubber.score_unknown" class="grid gap-2">
                <Label>逐局小分（選填）</Label>
                <GameScoresInput
                    v-model="rubber.game_scores"
                    :total-games="totalGames"
                />
            </div>

            <div class="grid gap-2">
                <Label :for="id('notes')">該點筆記（選填）</Label>
                <textarea
                    :id="id('notes')"
                    v-model="rubber.notes"
                    rows="2"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                    placeholder="臨場應對、關鍵球檢討"
                />
                <InputError :message="error('notes')" />
            </div>
        </div>
    </div>
</template>

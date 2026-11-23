<script setup lang="ts">
import { ChevronDown, ChevronUp, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import WinLossBadge from '@/components/match/WinLossBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option, PlayStyleOptions } from '@/types';
import DragHandle from './DragHandle.vue';
import EntrySelect from './EntrySelect.vue';
import RosterInput from './RosterInput.vue';
import RubberRow from './RubberRow.vue';
import ScoreInput from './ScoreInput.vue';
import {
    blankMatchup,
    matchHasContent,
    MAX_ROSTER,
    matchWon,
    type MatchupForm,
    type TeamTieForm,
    type EntryForm,
} from './types';
import { useExpandOnError } from './useExpandOnError';
import { useSortableList } from './useSortableList';

const props = defineProps<{
    entries: EntryForm[];
    title: string;
    formats: Option[];
    playStyles: PlayStyleOptions;
    errors: Record<string, string>;
    errorPrefix: string;
}>();

const emit = defineEmits<{ remove: [] }>();
const tie = defineModel<TeamTieForm>({ required: true });

const id = (field: string) => `${props.errorPrefix}.${field}`;
const error = (field: string) => props.errors[id(field)];
// 個別名字的錯誤（opponent_roster.3）也顯示在對手名單底下
const opponentRosterError = computed(
    () =>
        Object.entries(props.errors).find(([key]) =>
            key.startsWith(`${props.errorPrefix}.opponent_roster`),
        )?.[1],
);

/** 各點自動加總（只算有填完大比分的點） */
const computedPoints = computed(() => {
    let ours = 0;
    let theirs = 0;
    for (const r of tie.value.rubbers) {
        const won = matchWon(r);
        if (won === null) {
            continue;
        }
        if (won) {
            ours++;
        } else {
            theirs++;
        }
    }
    return { ours, theirs };
});

// 切回自動時，把手動欄位對齊自動加總，避免再切回手動時看到舊數字
watch(
    () => tie.value.points_manual,
    (manual) => {
        if (manual && tie.value.our_points === null) {
            tie.value.our_points = computedPoints.value.ours;
            tie.value.their_points = computedPoints.value.theirs;
        }
    },
);

// 送出後又改過總點數，就先藏起上一次的錯誤，免得已經填好還一直顯示「請填寫」
const pointsEdited = ref(false);
watch(
    () => props.errors,
    () => (pointsEdited.value = false),
);
watch(
    () => [
        tie.value.points_manual,
        tie.value.our_points,
        tie.value.their_points,
    ],
    () => (pointsEdited.value = true),
);
const pointsError = computed(() =>
    pointsEdited.value
        ? undefined
        : (error('our_points') ?? error('their_points')),
);

const COUNT_PRESETS = [3, 5, 7];
const MAX_RUBBERS = 9;

const countInput = ref<number | null>(null);

const hasError = useExpandOnError(
    () => props.errors,
    () => props.errorPrefix,
    () => (tie.value.expanded = true),
);

const points = computed(() =>
    tie.value.points_manual
        ? { ours: tie.value.our_points, theirs: tie.value.their_points }
        : computedPoints.value,
);

const tieWon = computed(() => {
    const { ours, theirs } = points.value;
    if (ours === null || theirs === null || ours === theirs) {
        return null;
    }
    return ours > theirs;
});

const rubberList = ref<HTMLElement | null>(null);

// 拖曳後點次跟著順序走：沿用原本用到的點次號碼，由小到大重新分配
useSortableList(
    rubberList,
    () => tie.value.rubbers,
    (rubbers) => {
        const numbers = rubbers.map((r) => r.rubber_no).sort((a, b) => a - b);
        rubbers.forEach((r, i) => (r.rubber_no = numbers[i]));
    },
);

/** 改成第 n 點；n 已經有別點用了就兩點互換，列表照點次排好 */
function renumber(rubber: MatchupForm, n: number) {
    const other = tie.value.rubbers.find(
        (r) => r !== rubber && r.rubber_no === n,
    );
    if (other) {
        other.rubber_no = rubber.rubber_no;
    }
    rubber.rubber_no = n;
    tie.value.rubbers.sort((a, b) => a.rubber_no - b.rubber_no);
}

/** 依點數一次補齊或刪掉尾端的點；刪到有填資料的點先確認 */
function setRubberCount(count: number | null) {
    if (count === null || !Number.isInteger(count)) {
        return;
    }
    const target = Math.min(Math.max(count, 1), MAX_RUBBERS);
    const rubbers = tie.value.rubbers;

    if (target < rubbers.length) {
        const removed = rubbers.slice(target);
        if (
            removed.some(matchHasContent) &&
            !window.confirm(`要刪掉後面 ${removed.length} 點已填的資料嗎？`)
        ) {
            return;
        }
        rubbers.splice(target);
        return;
    }

    while (rubbers.length < target) {
        const used = rubbers.map((r) => r.rubber_no);
        const next =
            Array.from({ length: MAX_RUBBERS }, (_, i) => i + 1).find(
                (n) => !used.includes(n),
            ) ?? rubbers.length + 1;
        const rubber = blankMatchup(next);
        // 團體賽每一點都要明確指定我方選手，預設不是本人
        rubber.involves_owner = false;
        rubbers.push(rubber);
    }
}
</script>

<template>
    <div
        v-if="!tie.expanded"
        class="flex items-center gap-1 rounded-xl border bg-muted/30 pl-1 text-sm transition-colors hover:bg-muted/60"
        :class="{ 'border-destructive': hasError }"
    >
        <DragHandle />
        <button
            type="button"
            class="flex min-w-0 flex-1 items-center gap-3 py-3 pr-3 text-left"
            aria-expanded="false"
            @click="tie.expanded = true"
        >
            <WinLossBadge :won="tieWon" />
            <span class="shrink-0 font-semibold">{{ title }}</span>
            <span
                v-if="tie.stage"
                class="hidden shrink-0 text-xs text-muted-foreground sm:inline"
                >{{ tie.stage }}</span
            >
            <span class="min-w-0 flex-1 truncate"
                ><span class="text-muted-foreground">vs</span>
                {{ tie.opponent_team || '（未填隊名）' }}</span
            >
            <span class="shrink-0 text-xs text-muted-foreground"
                >{{ tie.rubbers.length }} 點</span
            >
            <span class="shrink-0 font-semibold tabular-nums"
                >{{ points.ours ?? '—' }} : {{ points.theirs ?? '—' }}</span
            >
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
        </button>
    </div>
    <div v-else class="space-y-4 rounded-xl border bg-muted/30 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-1 font-semibold">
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
                    <Trash2 /> 移除團體對決
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    :aria-expanded="true"
                    @click="tie.expanded = false"
                >
                    <ChevronUp /> 收合
                </Button>
            </div>
        </div>

        <div v-if="entries.length" class="grid gap-2 sm:w-1/2 sm:pr-2">
            <Label :for="id('entry_key')">參賽項目</Label>
            <EntrySelect
                :id="id('entry_key')"
                v-model="tie.entry_key"
                :entries="entries"
            />
            <InputError :message="error('entry_key')" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label :for="id('opponent_team')">對手隊伍名稱</Label>
                <Input
                    :id="id('opponent_team')"
                    v-model="tie.opponent_team"
                    required
                    placeholder="例如：台大電機系隊"
                />
                <InputError :message="error('opponent_team')" />
            </div>
            <div class="grid gap-2">
                <Label :for="id('stage')">賽程階段（選填）</Label>
                <Input
                    :id="id('stage')"
                    v-model="tie.stage"
                    placeholder="例如：預賽第一場"
                />
                <InputError :message="error('stage')" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label :for="id('opponent_roster')">對手名單（選填）</Label>
            <p class="text-xs text-muted-foreground">
                把對方隊員一位一位加進來，填各點的對方選手時就可以直接選。
            </p>
            <RosterInput
                :id="id('opponent_roster')"
                v-model="tie.opponent_roster"
                :max="MAX_ROSTER"
            />
            <InputError :message="opponentRosterError" />
        </div>

        <div class="grid gap-2">
            <Label>團體總點數</Label>
            <div class="flex flex-wrap items-center gap-4">
                <ScoreInput
                    v-if="tie.points_manual"
                    v-model:ours="tie.our_points"
                    v-model:theirs="tie.their_points"
                    :max="9"
                    ours-label="我方勝點"
                    theirs-label="對方勝點"
                />
                <div v-else class="text-lg font-semibold tabular-nums">
                    {{ computedPoints.ours }} : {{ computedPoints.theirs }}
                    <span class="ml-1 text-sm font-normal text-muted-foreground"
                        >（由下方各點自動加總）</span
                    >
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="tie.points_manual"
                        type="checkbox"
                        class="size-4"
                    />
                    手動填寫（只記錄部分點次時）
                </label>
            </div>
            <InputError :message="pointsError" />
        </div>

        <div class="grid gap-2">
            <Label :for="id('notes')">團體賽整體備註（選填）</Label>
            <textarea
                :id="id('notes')"
                v-model="tie.notes"
                rows="2"
                class="rounded-md border bg-background px-3 py-2 text-sm"
                placeholder="排點策略、團隊氣氛、整體檢討"
            />
        </div>

        <div class="space-y-3">
            <div
                v-if="tie.rubbers.length === 0"
                class="space-y-2 rounded-lg border border-dashed bg-background p-4"
            >
                <Label :for="id('rubber_count')">這場團體賽共打幾點？</Label>
                <div class="flex flex-wrap items-center gap-2">
                    <Button
                        v-for="n in COUNT_PRESETS"
                        :key="n"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="setRubberCount(n)"
                    >
                        {{ n }} 點
                    </Button>
                    <span class="text-sm text-muted-foreground">或</span>
                    <input
                        :id="id('rubber_count')"
                        v-model.number="countInput"
                        type="number"
                        min="1"
                        :max="MAX_RUBBERS"
                        inputmode="numeric"
                        class="h-8 w-16 rounded-md border bg-background text-center tabular-nums"
                        @keydown.enter.prevent="setRubberCount(countInput)"
                    />
                    <Button
                        type="button"
                        size="sm"
                        :disabled="!countInput"
                        @click="setRubberCount(countInput)"
                    >
                        產生
                    </Button>
                </div>
                <p class="text-xs text-muted-foreground">
                    產生後每點只要填我方選手、對方選手和大比分，其他資料按「詳細」再補；填完可以收合成一列。
                </p>
            </div>

            <template v-else>
                <div class="flex items-center gap-2 text-sm">
                    <Label :for="id('rubber_count')">點數</Label>
                    <select
                        :id="id('rubber_count')"
                        :value="tie.rubbers.length"
                        class="h-8 rounded-md border bg-background px-2"
                        @change="
                            (e) => {
                                const el = e.target as HTMLSelectElement;
                                setRubberCount(Number(el.value));
                                el.value = String(tie.rubbers.length);
                            }
                        "
                    >
                        <option v-for="n in MAX_RUBBERS" :key="n" :value="n">
                            {{ n }} 點
                        </option>
                    </select>
                    <span class="text-muted-foreground"
                        >只記得部分點次時，在每點的「第 N
                        點」選點次，沒填的點次在賽事頁顯示「沒有紀錄」；減少點數會從最後一點刪起；按住左邊的把手可以拖曳調整順序</span
                    >
                </div>
                <InputError :message="error('rubbers')" />
                <div ref="rubberList" class="space-y-3">
                    <RubberRow
                        v-for="(rubber, index) in tie.rubbers"
                        :key="rubber.key"
                        v-model="tie.rubbers[index]"
                        :formats="formats"
                        :play-styles="playStyles"
                        :errors="errors"
                        :error-prefix="`${errorPrefix}.rubbers.${index}`"
                        :opponent-roster="tie.opponent_roster"
                        @renumber="(n) => renumber(rubber, n)"
                    />
                </div>
            </template>
        </div>
    </div>
</template>

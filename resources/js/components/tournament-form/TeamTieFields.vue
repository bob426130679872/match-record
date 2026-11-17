<script setup lang="ts">
import { Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';
import RubberRow from './RubberRow.vue';
import ScoreInput from './ScoreInput.vue';
import { blankMatchup, type MatchupForm, type TeamTieForm } from './types';

const props = defineProps<{
    title: string;
    formats: Option[];
    playStyles: Option[];
    errors: Record<string, string>;
    errorPrefix: string;
}>();

const emit = defineEmits<{ remove: [] }>();
const tie = defineModel<TeamTieForm>({ required: true });

const id = (field: string) => `${props.errorPrefix}.${field}`;
const error = (field: string) => props.errors[id(field)];

/** 各點自動加總（只算有填完大比分的點） */
const computedPoints = computed(() => {
    let ours = 0;
    let theirs = 0;
    for (const r of tie.value.rubbers) {
        if (
            r.our_games === null ||
            r.their_games === null ||
            r.our_games === r.their_games
        ) {
            continue;
        }
        if (r.our_games > r.their_games) {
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

const COUNT_PRESETS = [3, 5, 7];
const MAX_RUBBERS = 9;

const countInput = ref<number | null>(null);

function rubberHasContent(r: MatchupForm) {
    return (
        r.teammates.trim() !== '' ||
        r.opponent_name.trim() !== '' ||
        r.our_games !== null ||
        r.their_games !== null ||
        r.play_styles.length > 0 ||
        r.notes.trim() !== '' ||
        r.game_scores.some(([a, b]) => a !== '' || b !== '')
    );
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
            removed.some(rubberHasContent) &&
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
    <div class="space-y-4 rounded-xl border bg-muted/30 p-4">
        <div class="flex items-center justify-between">
            <div class="font-semibold">{{ title }}</div>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="text-muted-foreground hover:text-destructive"
                @click="emit('remove')"
            >
                <Trash2 /> 移除團體對決
            </Button>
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
            <InputError
                :message="error('our_points') ?? error('their_points')"
            />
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
                    產生後每點只要填我方選手、對方選手和大比分，其他資料按「詳細」再補。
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
                        >減少點數會從最後一點刪起</span
                    >
                </div>
                <InputError :message="error('rubbers')" />
                <RubberRow
                    v-for="(rubber, index) in tie.rubbers"
                    :key="rubber.key"
                    v-model="tie.rubbers[index]"
                    :formats="formats"
                    :play-styles="playStyles"
                    :errors="errors"
                    :error-prefix="`${errorPrefix}.rubbers.${index}`"
                />
            </template>
        </div>
    </div>
</template>

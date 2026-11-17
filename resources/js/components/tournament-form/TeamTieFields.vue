<script setup lang="ts">
import { Plus, Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Option } from '@/types';
import MatchupFields from './MatchupFields.vue';
import ScoreInput from './ScoreInput.vue';
import { blankMatchup, type TeamTieForm } from './types';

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

function addRubber() {
    const used = tie.value.rubbers.map((r) => r.rubber_no);
    const next =
        [1, 2, 3, 4, 5, 6, 7, 8, 9].find((n) => !used.includes(n)) ?? 1;
    tie.value.rubbers.push(blankMatchup(next));
}

function removeRubber(index: number) {
    tie.value.rubbers.splice(index, 1);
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
            <InputError :message="error('rubbers')" />
            <MatchupFields
                v-for="(rubber, index) in tie.rubbers"
                :key="rubber.key"
                v-model="tie.rubbers[index]"
                mode="rubber"
                :title="`第 ${rubber.rubber_no} 點`"
                :formats="formats"
                :play-styles="playStyles"
                :errors="errors"
                :error-prefix="`${errorPrefix}.rubbers.${index}`"
                @remove="removeRubber(index)"
            />
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="addRubber"
            >
                <Plus /> 新增第 {{ tie.rubbers.length + 1 }} 點
            </Button>
        </div>
    </div>
</template>

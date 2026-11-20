<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { ChevronsDownUp, ChevronsUpDown, Plus, Users, User } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { FormOptions } from '@/types';
import { computed, ref } from 'vue';
import MatchupFields from './MatchupFields.vue';
import TeamTieFields from './TeamTieFields.vue';
import {
    RESULT_SUGGESTIONS,
    STAGE_SUGGESTIONS,
    blankMatchup,
    blankTeamTie,
    splitRoster,
    type TournamentFormData,
} from './types';
import { useSortableList } from './useSortableList';
import {
    provideTournamentOwner,
    type TournamentOwner,
} from './useTournamentOwner';

const props = defineProps<
    FormOptions & {
        form: InertiaForm<TournamentFormData>;
        submitLabel: string;
        /** 編輯別人的賽事（共編）時傳入建立者；沒傳就是登入者自己 */
        owner?: TournamentOwner;
    }
>();

const emit = defineEmits<{ submit: [] }>();

provideTournamentOwner(() => props.owner);

const rosterCount = computed(() => splitRoster(props.form.roster).length);
// 個別名字的錯誤（roster.3）也顯示在名單底下
const rosterError = computed(() => {
    const errors = props.form.errors as Record<string, string | undefined>;
    const key = Object.keys(errors).find(
        (k) => k === 'roster' || k.startsWith('roster.'),
    );
    return key ? errors[key] : undefined;
});

const matchupList = ref<HTMLElement | null>(null);
const teamTieList = ref<HTMLElement | null>(null);
useSortableList(matchupList, () => props.form.matchups);
useSortableList(teamTieList, () => props.form.team_ties);

function addMatchup() {
    props.form.matchups.push(blankMatchup());
}

function addTeamTie() {
    props.form.team_ties.push(blankTeamTie());
}

function setAllExpanded(expanded: boolean) {
    for (const m of props.form.matchups) {
        m.expanded = expanded;
    }
    for (const t of props.form.team_ties) {
        t.expanded = expanded;
        for (const r of t.rubbers) {
            r.expanded = expanded;
        }
    }
}
</script>

<template>
    <form class="space-y-8" @submit.prevent="emit('submit')">
        <datalist id="stage-suggestions">
            <option v-for="s in STAGE_SUGGESTIONS" :key="s" :value="s" />
        </datalist>
        <datalist id="result-suggestions">
            <option v-for="s in RESULT_SUGGESTIONS" :key="s" :value="s" />
        </datalist>

        <section class="space-y-4">
            <h2 class="text-lg font-semibold">賽事資料</h2>

            <div class="grid gap-2">
                <Label for="title">比賽名稱</Label>
                <Input
                    id="title"
                    v-model="form.title"
                    required
                    placeholder="例如：115年大專盃桌球錦標賽"
                />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="starts_on">比賽日期</Label>
                    <Input
                        id="starts_on"
                        v-model="form.starts_on"
                        type="date"
                        required
                    />
                    <InputError :message="form.errors.starts_on" />
                </div>
                <div class="grid gap-2">
                    <Label for="ends_on">結束日期（多日賽事才填）</Label>
                    <Input
                        id="ends_on"
                        v-model="form.ends_on"
                        type="date"
                        :min="form.starts_on"
                    />
                    <InputError :message="form.errors.ends_on" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="venue">比賽地點／球館（選填）</Label>
                    <Input
                        id="venue"
                        v-model="form.venue"
                        placeholder="例如：新莊體育館"
                    />
                    <InputError :message="form.errors.venue" />
                </div>
                <div class="grid gap-2">
                    <Label for="result_label">最終成績／名次（選填）</Label>
                    <Input
                        id="result_label"
                        v-model="form.result_label"
                        list="result-suggestions"
                        placeholder="例如：八強"
                    />
                    <InputError :message="form.errors.result_label" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label>參賽組別</Label>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-for="category in categories"
                        :key="category.value"
                        type="button"
                        size="sm"
                        :variant="
                            form.category === category.value
                                ? 'default'
                                : 'outline'
                        "
                        @click="form.category = category.value"
                    >
                        {{ category.label }}
                    </Button>
                </div>
                <InputError :message="form.errors.category" />
            </div>

            <div
                v-if="form.category === 'team' || form.team_ties.length"
                class="grid gap-2"
            >
                <Label for="team_name">隊名（選填）</Label>
                <Input
                    id="team_name"
                    v-model="form.team_name"
                    maxlength="100"
                    placeholder="例如：不悅的黃悅"
                />
                <InputError :message="form.errors.team_name" />
            </div>

            <div
                v-if="form.category === 'team' || form.team_ties.length"
                class="grid gap-2"
            >
                <Label for="roster">參賽選手名單（選填）</Label>
                <textarea
                    id="roster"
                    v-model="form.roster"
                    rows="3"
                    placeholder="一行一位，或用逗號、頓號分隔，例如：黃悅、林宜慧、小武"
                    class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <p v-if="rosterCount" class="text-xs text-muted-foreground">
                    共 {{ rosterCount }} 位
                </p>
                <InputError :message="rosterError" />
            </div>

            <label class="flex items-start gap-3 rounded-lg border p-3">
                <input
                    v-model="form.is_public"
                    type="checkbox"
                    class="mt-0.5 size-4"
                />
                <span>
                    <span class="block font-medium">公開這場賽事</span>
                    <span class="text-sm text-muted-foreground"
                        >公開後會出現在你的戰績牆，並計入生涯數據；關閉則只有你登入後看得到。</span
                    >
                </span>
            </label>
        </section>

        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold">對戰紀錄</h2>
                    <p class="text-sm text-muted-foreground">
                        個人賽一場一筆；團體賽先建立團體對決，選好點數後一次展開各點。每一場都可以收合成一列，點一下再展開編輯；按住左邊的把手可以拖曳調整順序。
                    </p>
                </div>
                <div
                    v-if="form.matchups.length + form.team_ties.length > 0"
                    class="flex gap-1"
                >
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="setAllExpanded(false)"
                    >
                        <ChevronsDownUp /> 全部收合
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="setAllExpanded(true)"
                    >
                        <ChevronsUpDown /> 全部展開
                    </Button>
                </div>
            </div>

            <div ref="matchupList" class="space-y-3">
                <MatchupFields
                    v-for="(matchup, index) in form.matchups"
                    :key="matchup.key"
                    v-model="form.matchups[index]"
                    :title="`個人對戰 ${index + 1}`"
                    :formats="formats"
                    :play-styles="playStyles"
                    :errors="form.errors"
                    :error-prefix="`matchups.${index}`"
                    @remove="form.matchups.splice(index, 1)"
                />
            </div>

            <div ref="teamTieList" class="space-y-4">
                <TeamTieFields
                    v-for="(tie, index) in form.team_ties"
                    :key="tie.key"
                    v-model="form.team_ties[index]"
                    :title="`團體對決 ${index + 1}`"
                    :formats="formats"
                    :play-styles="playStyles"
                    :errors="form.errors"
                    :error-prefix="`team_ties.${index}`"
                    @remove="form.team_ties.splice(index, 1)"
                />
            </div>

            <div class="flex flex-wrap gap-2">
                <Button type="button" variant="outline" @click="addMatchup">
                    <Plus /><User /> 新增個人對戰
                </Button>
                <Button type="button" variant="outline" @click="addTeamTie">
                    <Plus /><Users /> 新增團體對決
                </Button>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-semibold">賽後總結與心得</h2>
            <p class="text-sm text-muted-foreground">
                支援 Markdown：<code>## 標題</code>、<code>- 條列</code
                >、<code>**粗體**</code>。
            </p>
            <textarea
                v-model="form.summary"
                rows="8"
                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                placeholder="整場比賽的狀態、檢討與下次要改進的地方"
            />
            <InputError :message="form.errors.summary" />
        </section>

        <div
            class="sticky bottom-0 -mx-4 flex items-center gap-3 border-t bg-background/95 px-4 py-3 backdrop-blur"
        >
            <Button type="submit" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                {{ submitLabel }}
            </Button>
            <span
                v-if="form.errors.lock_version"
                class="text-sm text-destructive"
                >{{ form.errors.lock_version }}</span
            >
            <span v-else-if="form.hasErrors" class="text-sm text-destructive"
                >有欄位需要修正，請往上檢查紅字。</span
            >
            <slot name="actions" />
        </div>
    </form>
</template>

<script setup lang="ts">
import { Head, Link, useRemember, usePage } from '@inertiajs/vue3';
import { ExternalLink, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { Ref } from 'vue';
import StatTile from '@/components/match/StatTile.vue';
import TournamentCard from '@/components/match/TournamentCard.vue';
import TournamentListToolbar from '@/components/match/TournamentListToolbar.vue';
import TournamentRow from '@/components/match/TournamentRow.vue';
import { Button } from '@/components/ui/button';
import {
    applyListState,
    categoryOptions,
    DEFAULT_LIST_STATE,
    type TournamentListState,
    type TournamentView,
    tagOptions,
    yearOptions,
} from '@/lib/tournamentList';
import { dashboard } from '@/routes';
import { show as playerShow } from '@/routes/players';
import { create, edit } from '@/routes/tournaments';
import type { CareerStats, TournamentCard as Card } from '@/types';

const props = defineProps<{
    tournaments: Card[];
    sharedTournaments: Card[];
    stats: CareerStats;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: '管理後台', href: dashboard() }],
    },
});

const user = computed(() => usePage().props.auth.user);
const privateCount = computed(
    () => props.tournaments.filter((t) => !t.is_public).length,
);

// 從編輯頁按上一頁回來時保留篩選條件
const listState = useRemember(
    ref<TournamentListState>({ ...DEFAULT_LIST_STATE }),
    'dashboard-list',
) as Ref<TournamentListState>;
// 舊版記住的狀態可能缺少新欄位
listState.value = { ...DEFAULT_LIST_STATE, ...listState.value };
const visible = computed(() =>
    applyListState(props.tournaments, listState.value),
);
const years = computed(() => yearOptions(props.tournaments));
const categories = computed(() => categoryOptions(props.tournaments));
const tags = computed(() => tagOptions(props.tournaments));

// 卡片／列表是個人偏好，記在這台瀏覽器
const VIEW_KEY = 'dashboard-view';
function readView(): TournamentView {
    try {
        return localStorage.getItem(VIEW_KEY) === 'list' ? 'list' : 'grid';
    } catch {
        return 'grid';
    }
}
const view = ref<TournamentView>(readView());
watch(view, (value) => {
    try {
        localStorage.setItem(VIEW_KEY, value);
    } catch {
        // 無痕模式等情況存不了，不影響使用
    }
});
</script>

<template>
    <Head title="管理後台" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">我的賽事</h1>
                <p class="text-sm text-muted-foreground">
                    共 {{ tournaments.length }} 場<template v-if="privateCount"
                        >，其中 {{ privateCount }} 場為私人</template
                    >
                </p>
            </div>
            <div class="flex gap-2">
                <Button variant="outline" as-child>
                    <Link :href="playerShow(user.username)"
                        ><ExternalLink /> 我的戰績牆</Link
                    >
                </Button>
                <Button as-child>
                    <Link :href="create()"><Plus /> 新增賽事</Link>
                </Button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <StatTile label="公開賽事" :value="stats.tournaments" />
            <StatTile
                label="單打勝 - 敗"
                :value="`${stats.singles.wins} - ${stats.singles.losses}`"
            />
            <StatTile
                label="單打勝率"
                :value="
                    stats.singles.win_rate === null
                        ? '—'
                        : `${stats.singles.win_rate}%`
                "
            />
            <StatTile
                label="雙打勝率"
                :value="
                    stats.doubles.win_rate === null
                        ? '—'
                        : `${stats.doubles.win_rate}%`
                "
            />
        </div>

        <div
            v-if="!tournaments.length"
            class="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center"
        >
            <div class="text-4xl">🏓</div>
            <p class="text-muted-foreground">
                還沒有任何賽事，記下你的第一場比賽吧！
            </p>
            <Button as-child>
                <Link :href="create()"><Plus /> 新增賽事</Link>
            </Button>
        </div>

        <template v-else>
            <div class="space-y-2">
                <TournamentListToolbar
                    v-model="listState"
                    v-model:view="view"
                    :years="years"
                    :categories="categories"
                    :tags="tags"
                />
                <p
                    v-if="visible.length !== tournaments.length"
                    class="text-sm text-muted-foreground"
                >
                    符合條件 {{ visible.length }} 場
                </p>
            </div>

            <p
                v-if="!visible.length"
                class="rounded-xl border border-dashed p-8 text-center text-muted-foreground"
            >
                沒有符合條件的賽事。
            </p>
            <div
                v-else-if="view === 'list'"
                class="divide-y overflow-hidden rounded-xl border bg-card"
            >
                <TournamentRow
                    v-for="tournament in visible"
                    :key="tournament.id"
                    :tournament="tournament"
                    :href="edit(tournament.id)"
                />
            </div>
            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <TournamentCard
                    v-for="tournament in visible"
                    :key="tournament.id"
                    :tournament="tournament"
                    :href="edit(tournament.id)"
                />
            </div>
        </template>

        <section v-if="sharedTournaments.length" class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold">共同編輯的賽事</h2>
                <p class="text-sm text-muted-foreground">
                    別人開給你編輯權限的賽事，不算進你的戰績。
                </p>
            </div>
            <div
                v-if="view === 'list'"
                class="divide-y overflow-hidden rounded-xl border bg-card"
            >
                <TournamentRow
                    v-for="tournament in sharedTournaments"
                    :key="tournament.id"
                    :tournament="tournament"
                    :href="edit(tournament.id)"
                    show-author
                />
            </div>
            <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <TournamentCard
                    v-for="tournament in sharedTournaments"
                    :key="tournament.id"
                    :tournament="tournament"
                    :href="edit(tournament.id)"
                    show-author
                />
            </div>
        </section>
    </div>
</template>

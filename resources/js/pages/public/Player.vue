<script setup lang="ts">
import type { FormDataConvertible } from '@inertiajs/core';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, Swords, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import MatchupView from '@/components/match/MatchupView.vue';
import TournamentCard from '@/components/match/TournamentCard.vue';
import WinRatePanel from '@/components/match/WinRatePanel.vue';
import TagFilter from '@/components/match/TagFilter.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/composables/useInitials';
import { statsQuery } from '@/lib/stats';
import { show as playerShow } from '@/routes/players';
import { edit as profileEdit } from '@/routes/profile';
import { show as tournamentShow } from '@/routes/tournaments';
import type {
    CareerStats,
    Matchup,
    Option,
    StatsFilter,
    StatsOptions,
    TournamentCard as Card,
} from '@/types';

type Filters = {
    year: number | null;
    category: string | null;
    q: string | null;
    opponent: string | null;
    tags: string[];
};

const props = defineProps<{
    player: {
        username: string;
        name: string;
        avatar: string | null;
        bio: string | null;
        blade: string | null;
        forehand_rubber: string | null;
        backhand_rubber: string | null;
    };
    stats: CareerStats;
    statsFilter: StatsFilter;
    statsOptions: StatsOptions;
    frequentOpponents: {
        name: string;
        matches: number;
        wins: number;
        losses: number;
    }[];
    tournaments: {
        data: Card[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        total: number;
    };
    headToHead: {
        opponent: string;
        wins: number;
        losses: number;
        matches: (Matchup & {
            tournament: { id: number; title: string; starts_on: string };
            opponent_team: string | null;
        })[];
    } | null;
    years: number[];
    categories: Option[];
    filters: Filters;
    isOwner: boolean;
}>();

const { getInitials } = useInitials();
const keyword = ref(props.filters.q ?? '');

const hasFilters = computed(() =>
    Object.values(props.filters).some((value) =>
        Array.isArray(value) ? value.length > 0 : value !== null,
    ),
);

const equipment = computed(() =>
    [
        props.player.blade && `底板 ${props.player.blade}`,
        props.player.forehand_rubber && `正手 ${props.player.forehand_rubber}`,
        props.player.backhand_rubber && `反手 ${props.player.backhand_rubber}`,
    ].filter(Boolean),
);

/** 依年份分組的時間軸 */
const timeline = computed(() => {
    const groups: { year: string; items: Card[] }[] = [];
    for (const tournament of props.tournaments.data) {
        const year = tournament.starts_on.slice(0, 4);
        const last = groups.at(-1);
        if (last?.year === year) {
            last.items.push(tournament);
        } else {
            groups.push({ year, items: [tournament] });
        }
    }
    return groups;
});

/** 賽事列表的條件和勝率的條件都放在網址上，彼此保留 */
function buildQuery(filters: Filters, stats: StatsFilter) {
    const query: Record<string, FormDataConvertible> = Object.fromEntries(
        Object.entries(filters).filter(
            ([, value]) =>
                value !== null &&
                value !== '' &&
                !(Array.isArray(value) && value.length === 0),
        ),
    );
    const statsParams = statsQuery(stats);
    if (Object.keys(statsParams).length > 0) {
        query.stats = statsParams;
    }
    return query;
}

function applyFilters(changes: Partial<Filters>) {
    router.get(
        playerShow.url(props.player.username),
        buildQuery({ ...props.filters, ...changes }, props.statsFilter),
        { preserveScroll: true, preserveState: true, replace: true },
    );
}

const statsLoading = ref(false);

/** 勝率條件改變時只重抓統計，不重抓賽事列表 */
function applyStatsFilter(changes: Partial<StatsFilter>) {
    router.get(
        playerShow.url(props.player.username),
        buildQuery(props.filters, { ...props.statsFilter, ...changes }),
        {
            only: ['stats', 'statsFilter'],
            preserveScroll: true,
            preserveState: true,
            replace: true,
            onStart: () => (statsLoading.value = true),
            onFinish: () => (statsLoading.value = false),
        },
    );
}

function search() {
    applyFilters({ q: keyword.value.trim() || null });
}

function clearFilters() {
    keyword.value = '';
    router.get(
        playerShow.url(props.player.username),
        buildQuery(
            { year: null, category: null, q: null, opponent: null, tags: [] },
            props.statsFilter,
        ),
        { preserveScroll: true },
    );
}

function tournamentHref(id: number) {
    return tournamentShow({ user: props.player.username, tournament: id });
}
</script>

<template>
    <Head :title="`${player.name}（@${player.username}）的桌球戰績`" />

    <section class="flex flex-col gap-4 sm:flex-row sm:items-center">
        <Avatar class="size-20 text-2xl">
            <AvatarImage
                v-if="player.avatar"
                :src="player.avatar"
                :alt="player.name"
            />
            <AvatarFallback>{{ getInitials(player.name) }}</AvatarFallback>
        </Avatar>
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-bold">{{ player.name }}</h1>
            <div class="text-muted-foreground">@{{ player.username }}</div>
            <p v-if="player.bio" class="mt-1">{{ player.bio }}</p>
            <p
                v-if="equipment.length"
                class="mt-1 text-sm text-muted-foreground"
            >
                {{ equipment.join(' · ') }}
            </p>
        </div>
        <Button v-if="isOwner" variant="outline" size="sm" as-child>
            <Link :href="profileEdit()">編輯個人檔案</Link>
        </Button>
    </section>

    <WinRatePanel
        :stats="stats"
        :filter="statsFilter"
        :options="statsOptions"
        :years="years"
        :categories="categories"
        :loading="statsLoading"
        @change="applyStatsFilter"
    />

    <h2 class="mt-8 text-lg font-semibold">賽事紀錄</h2>

    <section class="mt-3 space-y-3">
        <TagFilter
            :options="statsOptions.tags"
            :model-value="filters.tags"
            @update:model-value="(tags) => applyFilters({ tags })"
        />
        <div class="flex flex-wrap gap-2">
            <select
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :value="filters.year ?? ''"
                aria-label="年份"
                @change="
                    applyFilters({
                        year:
                            Number(
                                ($event.target as HTMLSelectElement).value,
                            ) || null,
                    })
                "
            >
                <option value="">全部年份</option>
                <option v-for="year in years" :key="year" :value="year">
                    {{ year }}
                </option>
            </select>
            <select
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :value="filters.category ?? ''"
                aria-label="組別"
                @change="
                    applyFilters({
                        category:
                            ($event.target as HTMLSelectElement).value || null,
                    })
                "
            >
                <option value="">全部組別</option>
                <option v-for="c in categories" :key="c.value" :value="c.value">
                    {{ c.label }}
                </option>
            </select>
            <form class="flex min-w-48 flex-1 gap-2" @submit.prevent="search">
                <Input
                    v-model="keyword"
                    placeholder="搜尋比賽名稱或對手"
                    class="h-9"
                />
                <Button type="submit" size="sm" variant="secondary" class="h-9">
                    <Search /> 搜尋
                </Button>
            </form>
            <Button
                v-if="hasFilters"
                variant="ghost"
                size="sm"
                class="h-9"
                @click="clearFilters"
            >
                <X /> 清除篩選
            </Button>
        </div>

        <div
            v-if="frequentOpponents.length"
            class="flex flex-wrap items-center gap-2"
        >
            <span
                class="inline-flex items-center gap-1 text-sm text-muted-foreground"
                ><Swords class="size-4" /> 常交手：</span
            >
            <button
                v-for="opponent in frequentOpponents"
                :key="opponent.name"
                type="button"
                class="rounded-full border px-3 py-1 text-sm transition-colors hover:bg-accent"
                :class="{
                    'border-primary bg-primary text-primary-foreground hover:bg-primary/90':
                        filters.opponent === opponent.name,
                }"
                @click="
                    applyFilters({
                        opponent:
                            filters.opponent === opponent.name
                                ? null
                                : opponent.name,
                    })
                "
            >
                {{ opponent.name }}
                <span class="tabular-nums opacity-70"
                    >{{ opponent.wins }}-{{ opponent.losses }}</span
                >
            </button>
        </div>
    </section>

    <section v-if="headToHead" class="mt-6 rounded-xl border bg-card">
        <div class="flex items-center justify-between border-b p-4">
            <div>
                <div class="text-sm text-muted-foreground">交手紀錄</div>
                <div class="text-lg font-semibold">
                    vs {{ headToHead.opponent }}
                </div>
            </div>
            <div class="text-right">
                <div class="text-2xl font-semibold tabular-nums">
                    <span class="text-emerald-600">{{ headToHead.wins }}</span>
                    :
                    <span class="text-rose-600">{{ headToHead.losses }}</span>
                </div>
                <div class="text-sm text-muted-foreground">
                    共 {{ headToHead.matches.length }} 場
                </div>
            </div>
        </div>
        <div class="divide-y">
            <div
                v-for="match in headToHead.matches"
                :key="match.id"
                class="p-4"
            >
                <Link
                    :href="tournamentHref(match.tournament.id)"
                    class="mb-2 block text-sm text-muted-foreground hover:underline"
                >
                    {{ match.tournament.starts_on }} ·
                    {{ match.tournament.title }}
                    <template v-if="match.opponent_team">
                        · vs {{ match.opponent_team }}</template
                    >
                </Link>
                <MatchupView :matchup="match" :owner-name="player.name" />
            </div>
        </div>
    </section>

    <section class="mt-8">
        <div
            v-if="!tournaments.data.length"
            class="rounded-xl border border-dashed p-10 text-center text-muted-foreground"
        >
            {{ hasFilters ? '沒有符合條件的賽事。' : '還沒有公開的賽事紀錄。' }}
        </div>

        <div v-for="group in timeline" :key="group.year" class="mb-8">
            <h2 class="mb-3 text-lg font-semibold">{{ group.year }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <TournamentCard
                    v-for="tournament in group.items"
                    :key="tournament.id"
                    :tournament="tournament"
                    :href="tournamentHref(tournament.id)"
                />
            </div>
        </div>

        <nav
            v-if="tournaments.last_page > 1"
            class="flex items-center justify-center gap-3"
        >
            <Button
                variant="outline"
                size="sm"
                :disabled="!tournaments.prev_page_url"
                as-child
            >
                <Link :href="tournaments.prev_page_url ?? '#'" preserve-scroll
                    >上一頁</Link
                >
            </Button>
            <span class="text-sm text-muted-foreground"
                >{{ tournaments.current_page }} /
                {{ tournaments.last_page }}</span
            >
            <Button
                variant="outline"
                size="sm"
                :disabled="!tournaments.next_page_url"
                as-child
            >
                <Link :href="tournaments.next_page_url ?? '#'">下一頁</Link>
            </Button>
        </nav>
    </section>
</template>

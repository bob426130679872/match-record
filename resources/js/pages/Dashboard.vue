<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, Plus } from '@lucide/vue';
import { computed } from 'vue';
import StatTile from '@/components/match/StatTile.vue';
import TournamentCard from '@/components/match/TournamentCard.vue';
import { Button } from '@/components/ui/button';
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

        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <TournamentCard
                v-for="tournament in tournaments"
                :key="tournament.id"
                :tournament="tournament"
                :href="edit(tournament.id)"
            />
        </div>

        <section v-if="sharedTournaments.length" class="space-y-3">
            <div>
                <h2 class="text-lg font-semibold">共同編輯的賽事</h2>
                <p class="text-sm text-muted-foreground">
                    別人開給你編輯權限的賽事，不算進你的戰績。
                </p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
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

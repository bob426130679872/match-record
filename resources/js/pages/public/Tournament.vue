<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    ChevronLeft,
    Download,
    FileText,
    Lock,
    MapPin,
    Pencil,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import MatchupView from '@/components/match/MatchupView.vue';
import PhotoViewer from '@/components/PhotoViewer.vue';
import RecordSplit from '@/components/match/RecordSplit.vue';
import TeamTieView from '@/components/match/TeamTieView.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { entryTeamNames, resultBadges } from '@/lib/entries';
import { formatDateRange, formatFileSize } from '@/lib/format';
import { show as playerShow } from '@/routes/players';
import { edit } from '@/routes/tournaments';
import type {
    Matchup,
    PlayerSummary,
    TeamTie,
    TournamentDetail,
    TournamentEntry,
} from '@/types';

const props = defineProps<{
    player: PlayerSummary;
    tournament: TournamentDetail;
    canEdit: boolean;
}>();

/** 本人出賽的勝敗，單打和雙打分開 */
const record = computed(() => {
    const mine = [
        ...props.tournament.matchups,
        ...props.tournament.team_ties.flatMap((tie) => tie.rubbers),
    ].filter((m) => m.involves_owner && m.won !== null);
    const count = (format: string) => {
        const matches = mine.filter((m) => m.format === format);
        const wins = matches.filter((m) => m.won).length;
        return { wins, losses: matches.length - wins };
    };
    return { singles: count('singles'), doubles: count('doubles') };
});

/**
 * 依參賽項目分段，照項目的順序；沒指定項目的對戰放在最後一段。
 * 沒有任何項目時只有一段，畫面跟以前一樣。
 */
const sections = computed(() => {
    const list: {
        key: string;
        entry: TournamentEntry | null;
        matchups: Matchup[];
        ties: TeamTie[];
    }[] = props.tournament.entries.map((entry) => ({
        key: `e${entry.id}`,
        entry,
        matchups: props.tournament.matchups.filter(
            (m) => m.entry_id === entry.id,
        ),
        ties: props.tournament.team_ties.filter((t) => t.entry_id === entry.id),
    }));
    const ids = new Set(props.tournament.entries.map((e) => e.id));
    list.push({
        key: 'none',
        entry: null,
        matchups: props.tournament.matchups.filter(
            (m) => m.entry_id === null || !ids.has(m.entry_id),
        ),
        ties: props.tournament.team_ties.filter(
            (t) => t.entry_id === null || !ids.has(t.entry_id),
        ),
    });
    return list.filter(
        (section) =>
            section.entry !== null ||
            section.matchups.length ||
            section.ties.length,
    );
});

const grouped = computed(() => props.tournament.entries.length > 0);

const viewing = ref<number | null>(null);
</script>

<template>
    <Head :title="`${tournament.title} - ${player.name}`" />

    <Link
        :href="playerShow(player.username)"
        class="mb-4 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
    >
        <ChevronLeft class="size-4" /> {{ player.name }} 的戰績牆
    </Link>

    <div
        v-if="tournament.cover_url"
        class="mb-6 aspect-[21/9] overflow-hidden rounded-xl bg-muted"
    >
        <img
            :src="tournament.cover_url"
            :alt="tournament.title"
            class="size-full object-cover"
        />
    </div>

    <header class="flex flex-col gap-3 sm:flex-row sm:items-start">
        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <Badge variant="outline">{{ tournament.category_label }}</Badge>
                <Badge v-for="badge in resultBadges(tournament)" :key="badge">{{
                    badge
                }}</Badge>
                <Badge v-if="!tournament.is_public" variant="secondary"
                    ><Lock /> 私人，只有你看得到</Badge
                >
            </div>
            <h1 class="text-2xl font-bold sm:text-3xl">
                {{ tournament.title }}
            </h1>
            <div
                class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted-foreground"
            >
                <span class="inline-flex items-center gap-1"
                    ><CalendarDays class="size-4" />{{
                        formatDateRange(
                            tournament.starts_on,
                            tournament.ends_on,
                        )
                    }}</span
                >
                <span
                    v-if="tournament.venue"
                    class="inline-flex items-center gap-1"
                    ><MapPin class="size-4" />{{ tournament.venue }}</span
                >
                <span
                    v-if="tournament.team_name"
                    class="inline-flex items-center gap-1"
                    ><Users class="size-4" />隊名：{{
                        tournament.team_name
                    }}</span
                >
                <span
                    v-for="team in entryTeamNames(tournament.entries)"
                    :key="team"
                    class="inline-flex items-center gap-1"
                    ><Users class="size-4" />{{ team }}</span
                >
            </div>
            <p
                v-if="tournament.roster.length"
                class="mt-1 text-sm text-muted-foreground"
            >
                參賽選手：{{ tournament.roster.join('、') }}
            </p>
        </div>
        <div class="flex items-center gap-3">
            <RecordSplit
                class="text-right text-lg font-semibold"
                :singles="record.singles"
                :doubles="record.doubles"
            />
            <Button v-if="canEdit" variant="outline" size="sm" as-child>
                <Link :href="edit(tournament.id)"><Pencil /> 編輯</Link>
            </Button>
        </div>
    </header>

    <section v-if="tournament.summary_html" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">賽後心得</h2>
        <div
            class="prose-match rounded-xl border bg-card p-5"
            v-html="tournament.summary_html"
        />
    </section>

    <section
        v-for="section in sections"
        :key="section.key"
        class="mt-8 space-y-4"
    >
        <div v-if="grouped" class="space-y-1">
            <h2 class="flex flex-wrap items-center gap-2 text-lg font-semibold">
                {{ section.entry?.name ?? '其他對戰' }}
                <Badge v-if="section.entry?.result">{{
                    section.entry.result
                }}</Badge>
            </h2>
            <div
                v-if="section.entry"
                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground"
            >
                <span
                    v-if="section.entry.team_name"
                    class="inline-flex items-center gap-1"
                    ><Users class="size-4" />{{ section.entry.team_name }}</span
                >
                <span
                    v-for="tag in section.entry.tags"
                    :key="tag"
                    class="rounded-full bg-secondary px-2 py-0.5 text-xs text-secondary-foreground"
                    >#{{ tag }}</span
                >
            </div>
        </div>
        <div v-if="section.matchups.length">
            <h3
                :class="
                    grouped
                        ? 'mb-2 text-sm font-medium text-muted-foreground'
                        : 'mb-3 text-lg font-semibold'
                "
            >
                對戰紀錄
            </h3>
            <div class="divide-y rounded-xl border bg-card">
                <div
                    v-for="matchup in section.matchups"
                    :key="matchup.id"
                    class="px-4 py-3"
                >
                    <MatchupView :matchup="matchup" :owner-name="player.name" />
                </div>
            </div>
        </div>
        <div v-if="section.ties.length">
            <h3
                :class="
                    grouped
                        ? 'mb-2 text-sm font-medium text-muted-foreground'
                        : 'mb-3 text-lg font-semibold'
                "
            >
                團體對決
            </h3>
            <div class="space-y-4">
                <TeamTieView
                    v-for="tie in section.ties"
                    :key="tie.id"
                    :tie="tie"
                    :owner-name="player.name"
                />
            </div>
        </div>
    </section>

    <section v-if="tournament.photos.length" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">賽事相簿</h2>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
            <button
                v-for="(photo, index) in tournament.photos"
                :key="photo.id"
                type="button"
                class="group relative aspect-square overflow-hidden rounded-lg bg-muted"
                @click="viewing = index"
            >
                <img
                    :src="photo.thumb_url"
                    :alt="photo.caption ?? tournament.title"
                    loading="lazy"
                    class="size-full object-cover transition-transform group-hover:scale-105"
                />
                <span
                    v-if="photo.caption"
                    class="absolute inset-x-0 bottom-0 truncate bg-black/50 px-2 py-1 text-left text-xs text-white"
                    >{{ photo.caption }}</span
                >
            </button>
        </div>
    </section>

    <section v-if="tournament.documents.length" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">相關文件</h2>
        <ul class="divide-y overflow-hidden rounded-xl border bg-card">
            <li v-for="doc in tournament.documents" :key="doc.id">
                <a
                    :href="doc.url"
                    class="flex items-center gap-3 px-4 py-3 text-sm transition-colors hover:bg-muted/50"
                >
                    <FileText class="size-5 shrink-0 text-muted-foreground" />
                    <span class="min-w-0 flex-1 truncate font-medium">{{
                        doc.name
                    }}</span>
                    <Lock
                        v-if="!doc.is_public"
                        class="size-3.5 shrink-0 text-muted-foreground"
                        aria-label="不公開，只有編輯者看得到"
                    />
                    <span
                        class="shrink-0 text-xs text-muted-foreground tabular-nums"
                        >{{ formatFileSize(doc.size) }}</span
                    >
                    <Download class="size-4 shrink-0 text-muted-foreground" />
                </a>
            </li>
        </ul>
    </section>

    <PhotoViewer
        v-model="viewing"
        :photos="tournament.photos"
        :fallback-title="tournament.title"
    />
</template>

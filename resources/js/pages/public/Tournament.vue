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
import RecordSplit from '@/components/match/RecordSplit.vue';
import TeamTieView from '@/components/match/TeamTieView.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { formatDateRange, formatFileSize } from '@/lib/format';
import { show as playerShow } from '@/routes/players';
import { edit } from '@/routes/tournaments';
import type { Photo, PlayerSummary, TournamentDetail } from '@/types';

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

const viewing = ref<Photo | null>(null);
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
                <Badge v-if="tournament.result_label">{{
                    tournament.result_label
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

    <section v-if="tournament.matchups.length" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">對戰紀錄</h2>
        <div class="divide-y rounded-xl border bg-card">
            <div
                v-for="matchup in tournament.matchups"
                :key="matchup.id"
                class="px-4 py-3"
            >
                <MatchupView :matchup="matchup" :owner-name="player.name" />
            </div>
        </div>
    </section>

    <section v-if="tournament.team_ties.length" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">團體對決</h2>
        <div class="space-y-4">
            <TeamTieView
                v-for="tie in tournament.team_ties"
                :key="tie.id"
                :tie="tie"
                :owner-name="player.name"
            />
        </div>
    </section>

    <section v-if="tournament.photos.length" class="mt-8">
        <h2 class="mb-3 text-lg font-semibold">賽事相簿</h2>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
            <button
                v-for="photo in tournament.photos"
                :key="photo.id"
                type="button"
                class="group relative aspect-square overflow-hidden rounded-lg bg-muted"
                @click="viewing = photo"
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

    <Dialog
        :open="viewing !== null"
        @update:open="(open) => !open && (viewing = null)"
    >
        <DialogContent class="max-w-4xl p-2 sm:max-w-4xl">
            <DialogTitle class="sr-only">{{
                viewing?.caption ?? tournament.title
            }}</DialogTitle>
            <img
                v-if="viewing"
                :src="viewing.url"
                :alt="viewing.caption ?? tournament.title"
                class="max-h-[80vh] w-full rounded object-contain"
            />
            <p v-if="viewing?.caption" class="px-2 pb-1 text-sm">
                {{ viewing.caption }}
            </p>
        </DialogContent>
    </Dialog>
</template>

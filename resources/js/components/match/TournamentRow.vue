<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { ChevronRight, Lock } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { entryTeamNames, resultBadges } from '@/lib/entries';
import { formatDateRange } from '@/lib/format';
import type { TournamentCard } from '@/types';
import RecordSplit from './RecordSplit.vue';

/** 列表模式的一列：日期、名稱、類型、成績、戰績 */
defineProps<{
    tournament: TournamentCard;
    href: NonNullable<InertiaLinkProps['href']>;
    showAuthor?: boolean;
}>();
</script>

<template>
    <Link
        :href="href"
        class="group flex items-center gap-3 px-4 py-3 text-sm transition-colors hover:bg-muted/50"
    >
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <Lock
                    v-if="!tournament.is_public"
                    class="size-3.5 shrink-0 text-muted-foreground"
                    aria-label="私人"
                />
                <span class="font-medium">{{ tournament.title }}</span>
                <Badge
                    v-for="badge in resultBadges(tournament)"
                    :key="badge"
                    class="font-normal"
                    >{{ badge }}</Badge
                >
            </div>
            <div
                class="mt-0.5 flex flex-wrap items-center gap-x-3 text-xs text-muted-foreground"
            >
                <span class="tabular-nums">{{
                    formatDateRange(tournament.starts_on, tournament.ends_on)
                }}</span>
                <span>{{ tournament.category_label }}</span>
                <span v-if="tournament.venue">{{ tournament.venue }}</span>
                <span v-if="tournament.team_name"
                    >隊名：{{ tournament.team_name }}</span
                >
                <span
                    v-for="team in entryTeamNames(tournament.entries)"
                    :key="team"
                    >{{ team }}</span
                >
                <span v-if="showAuthor && tournament.user"
                    >@{{ tournament.user.username }}</span
                >
            </div>
        </div>
        <RecordSplit
            class="shrink-0 text-right text-xs sm:text-sm"
            :singles="{ wins: tournament.wins, losses: tournament.losses }"
            :doubles="{
                wins: tournament.doubles_wins,
                losses: tournament.doubles_losses,
            }"
        />
        <ChevronRight
            class="size-4 shrink-0 text-muted-foreground group-hover:text-foreground"
        />
    </Link>
</template>

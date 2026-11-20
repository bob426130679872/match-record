<script setup lang="ts">
import RecordSplit from './RecordSplit.vue';
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { CalendarDays, Lock, MapPin } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { entryNames, resultBadges } from '@/lib/entries';
import { formatDateRange } from '@/lib/format';
import type { TournamentCard } from '@/types';

defineProps<{
    tournament: TournamentCard;
    href: NonNullable<InertiaLinkProps['href']>;
    showAuthor?: boolean;
}>();
</script>

<template>
    <Link
        :href="href"
        class="group flex flex-col overflow-hidden rounded-xl border bg-card transition-shadow hover:shadow-md"
    >
        <div class="relative aspect-[16/9] overflow-hidden bg-muted">
            <img
                v-if="tournament.cover_thumb_url"
                :src="tournament.cover_thumb_url"
                :alt="tournament.title"
                loading="lazy"
                class="size-full object-cover transition-transform group-hover:scale-105"
            />
            <div
                v-else
                class="flex size-full items-center justify-center text-4xl"
            >
                🏓
            </div>
            <Badge
                v-if="!tournament.is_public"
                variant="secondary"
                class="absolute top-2 left-2"
            >
                <Lock /> 私人
            </Badge>
            <div
                v-if="resultBadges(tournament).length"
                class="absolute top-2 right-2 flex max-w-[70%] flex-wrap justify-end gap-1"
            >
                <Badge v-for="badge in resultBadges(tournament)" :key="badge">{{
                    badge
                }}</Badge>
            </div>
        </div>
        <div class="flex flex-1 flex-col gap-2 p-4">
            <div class="flex items-start justify-between gap-2">
                <h3 class="leading-snug font-semibold">
                    {{ tournament.title }}
                </h3>
                <RecordSplit
                    class="shrink-0 text-right text-sm font-medium"
                    :singles="{
                        wins: tournament.wins,
                        losses: tournament.losses,
                    }"
                    :doubles="{
                        wins: tournament.doubles_wins,
                        losses: tournament.doubles_losses,
                    }"
                />
            </div>
            <div
                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted-foreground"
            >
                <span class="inline-flex items-center gap-1"
                    ><CalendarDays class="size-3.5" />{{
                        formatDateRange(
                            tournament.starts_on,
                            tournament.ends_on,
                        )
                    }}</span
                >
                <span
                    v-if="tournament.venue"
                    class="inline-flex items-center gap-1"
                    ><MapPin class="size-3.5" />{{ tournament.venue }}</span
                >
            </div>
            <div class="mt-auto flex items-center justify-between pt-1">
                <Badge v-if="tournament.entries.length" variant="outline">{{
                    entryNames(tournament.entries)
                }}</Badge>
                <span
                    v-if="showAuthor && tournament.user"
                    class="text-sm text-muted-foreground"
                    >@{{ tournament.user.username }}</span
                >
            </div>
        </div>
    </Link>
</template>

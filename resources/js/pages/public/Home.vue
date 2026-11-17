<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import TournamentCard from '@/components/match/TournamentCard.vue';
import { Button } from '@/components/ui/button';
import { dashboard, register } from '@/routes';
import { show as tournamentShow } from '@/routes/tournaments';
import type { TournamentCard as Card } from '@/types';

defineProps<{ latestTournaments: Card[] }>();

const user = computed(() => usePage().props.auth.user);

const features = [
    {
        icon: '🏆',
        title: '圖文賽事紀錄',
        text: '公開賽、大專盃、社團賽、友誼賽，每一場都留下名次、相簿與賽後心得。',
    },
    {
        icon: '📋',
        title: '逐場比分復盤',
        text: '個人賽與團體賽都能記，逐局小分、對手打法、關鍵球檢討一次整理。',
    },
    {
        icon: '🔗',
        title: '專屬戰績網址',
        text: '自動統計生涯勝率，用 /@你的代稱 分享給球友與隊友。',
    },
];
</script>

<template>
    <Head title="桌球個人戰績牆" />

    <section class="py-8 text-center sm:py-14">
        <h1 class="text-3xl font-bold tracking-tight sm:text-5xl">
            把每一場球，<br class="sm:hidden" />都變成你的戰績
        </h1>
        <p class="mx-auto mt-4 max-w-xl text-muted-foreground sm:text-lg">
            給桌球選手的個人圖文戰績牆。記錄比分、對手打法與賽後復盤，生成專屬網址分享給球友。
        </p>
        <div class="mt-6 flex justify-center gap-3">
            <Button size="lg" as-child>
                <Link :href="user ? dashboard() : register()">{{
                    user ? '前往管理後台' : '免費建立戰績牆'
                }}</Link>
            </Button>
        </div>
    </section>

    <section class="grid gap-4 sm:grid-cols-3">
        <div
            v-for="feature in features"
            :key="feature.title"
            class="rounded-xl border bg-card p-5"
        >
            <div class="text-3xl">{{ feature.icon }}</div>
            <h2 class="mt-2 font-semibold">{{ feature.title }}</h2>
            <p class="mt-1 text-sm text-muted-foreground">{{ feature.text }}</p>
        </div>
    </section>

    <section v-if="latestTournaments.length" class="mt-12">
        <h2 class="mb-4 text-xl font-semibold">最新公開賽事</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <TournamentCard
                v-for="tournament in latestTournaments"
                :key="tournament.id"
                :tournament="tournament"
                :href="
                    tournamentShow({
                        user: tournament.user!.username,
                        tournament: tournament.id,
                    })
                "
                show-author
            />
        </div>
    </section>
</template>

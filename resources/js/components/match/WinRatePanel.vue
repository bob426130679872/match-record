<script setup lang="ts">
import { RotateCcw, Search } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { DEFAULT_STATS_FILTER } from '@/lib/stats';
import type { CareerStats, Option, StatsFilter, StatsOptions } from '@/types';
import StatTile from './StatTile.vue';
import TagFilter from './TagFilter.vue';

/**
 * 生涯勝率：以一場一場的對戰計算（不是團體對決的勝負）。
 * 主要看單打，雙打另外列一區、不混在一起。改任何條件就重新計算。
 */
const props = defineProps<{
    stats: CareerStats;
    filter: StatsFilter;
    options: StatsOptions;
    years: number[];
    categories: Option[];
    loading: boolean;
}>();

const emit = defineEmits<{ change: [changes: Partial<StatsFilter>] }>();

const SOURCE_CHOICES = [
    { value: 'all', label: '全部比賽' },
    { value: 'individual', label: '個人賽' },
    { value: 'team', label: '團體賽各點' },
];

const opponent = ref(props.filter.opponent ?? '');
watch(
    () => props.filter.opponent,
    (value) => (opponent.value = value ?? ''),
);

const isDefault = computed(() =>
    (Object.keys(DEFAULT_STATS_FILTER) as (keyof StatsFilter)[]).every((key) =>
        key === 'tags'
            ? props.filter.tags.length === 0
            : props.filter[key] === DEFAULT_STATS_FILTER[key],
    ),
);

function rate(value: number | null): string {
    return value === null ? '—' : `${value}%`;
}

function selectValue(event: Event): string | null {
    return (event.target as HTMLSelectElement).value || null;
}
</script>

<template>
    <section class="mt-6 rounded-xl border bg-card p-4">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-lg font-semibold">
                {{ isDefault ? '生涯勝率' : '篩選後的勝率' }}
            </h2>
            <p class="text-xs text-muted-foreground">
                以每一場對戰計算，團體賽只算你上場的點；單打、雙打分開算。
            </p>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <div class="flex h-9 overflow-hidden rounded-md border text-sm">
                <button
                    v-for="choice in SOURCE_CHOICES"
                    :key="choice.value"
                    type="button"
                    class="px-3 transition-colors"
                    :class="
                        filter.source === choice.value
                            ? 'bg-primary text-primary-foreground'
                            : 'hover:bg-muted'
                    "
                    @click="
                        emit('change', {
                            source: choice.value as StatsFilter['source'],
                        })
                    "
                >
                    {{ choice.label }}
                </button>
            </div>
        </div>

        <TagFilter
            class="mt-2"
            :options="options.tags"
            :model-value="filter.tags"
            @update:model-value="(tags) => emit('change', { tags })"
        />

        <div class="mt-2 flex flex-wrap gap-2">
            <select
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :value="filter.year ?? ''"
                aria-label="年份"
                @change="
                    emit('change', {
                        year: Number(selectValue($event)) || null,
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
                :value="filter.category ?? ''"
                aria-label="賽事組別"
                @change="emit('change', { category: selectValue($event) })"
            >
                <option value="">全部組別</option>
                <option v-for="c in categories" :key="c.value" :value="c.value">
                    {{ c.label }}
                </option>
            </select>
            <select
                v-if="options.stages.length"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :value="filter.stage ?? ''"
                aria-label="賽程階段"
                @change="emit('change', { stage: selectValue($event) })"
            >
                <option value="">全部階段</option>
                <option v-for="s in options.stages" :key="s" :value="s">
                    {{ s }}
                </option>
            </select>
            <select
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :value="filter.play_style ?? ''"
                aria-label="對手打法"
                @change="emit('change', { play_style: selectValue($event) })"
            >
                <option value="">全部對手打法</option>
                <option
                    v-for="style in options.play_styles"
                    :key="style.value"
                    :value="style.value"
                >
                    對{{ style.label }}
                </option>
            </select>
            <form
                class="flex min-w-48 flex-1 gap-2"
                @submit.prevent="
                    emit('change', { opponent: opponent.trim() || null })
                "
            >
                <Input
                    v-model="opponent"
                    placeholder="對手姓名"
                    class="h-9"
                    aria-label="對手姓名"
                />
                <Button type="submit" size="sm" variant="secondary" class="h-9">
                    <Search /> 套用
                </Button>
            </form>
            <Button
                v-if="!isDefault"
                variant="ghost"
                size="sm"
                class="h-9"
                @click="emit('change', { ...DEFAULT_STATS_FILTER })"
            >
                <RotateCcw /> 清除條件
            </Button>
        </div>

        <div class="transition-opacity" :class="{ 'opacity-50': loading }">
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <StatTile label="總參賽數" :value="stats.tournaments" />
                <StatTile label="單打場次" :value="stats.singles.matches" />
                <StatTile
                    label="單打勝 - 敗"
                    :value="`${stats.singles.wins} - ${stats.singles.losses}`"
                />
                <StatTile
                    label="單打勝率"
                    :value="rate(stats.singles.win_rate)"
                />
            </div>
            <p
                v-if="stats.singles.matches > 0"
                class="mt-2 text-sm text-muted-foreground tabular-nums"
            >
                單打局數 {{ stats.singles.games_won }} -
                {{ stats.singles.games_lost }}
            </p>

            <div
                class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-1 rounded-lg border bg-muted/30 px-4 py-3 text-sm tabular-nums"
            >
                <span class="font-semibold">雙打</span>
                <template v-if="stats.doubles.matches > 0">
                    <span>{{ stats.doubles.matches }} 場</span>
                    <span
                        ><span class="text-emerald-600"
                            >{{ stats.doubles.wins }}勝</span
                        >
                        <span class="text-rose-600"
                            >{{ stats.doubles.losses }}敗</span
                        ></span
                    >
                    <span>勝率 {{ rate(stats.doubles.win_rate) }}</span>
                    <span class="text-muted-foreground"
                        >局數 {{ stats.doubles.games_won }} -
                        {{ stats.doubles.games_lost }}</span
                    >
                </template>
                <span v-else class="text-muted-foreground"
                    >沒有符合條件的雙打</span
                >
            </div>
        </div>
    </section>
</template>

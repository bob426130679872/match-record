<script setup lang="ts">
import { LayoutGrid, List, Search, X } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    DEFAULT_LIST_STATE,
    isFiltered,
    SORT_OPTIONS,
    type TournamentListState,
    type TournamentView,
} from '@/lib/tournamentList';
import type { Option } from '@/types';
import TagFilter from './TagFilter.vue';

/** 我的賽事：搜尋、年份、類型、公開狀態、排序與卡片／列表切換 */
defineProps<{ years: string[]; categories: Option[]; tags: string[] }>();

const state = defineModel<TournamentListState>({ required: true });
const view = defineModel<TournamentView>('view', { required: true });

const filtered = computed(() => isFiltered(state.value));

function clear() {
    state.value = { ...DEFAULT_LIST_STATE, sort: state.value.sort };
}

const selectClass = 'h-9 rounded-md border bg-background px-2 text-sm';
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-44 flex-1">
            <Search
                class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                v-model="state.keyword"
                type="search"
                placeholder="搜尋名稱、隊名、選手、地點、成績"
                aria-label="搜尋賽事"
                class="h-9 pl-8"
            />
        </div>
        <select v-model="state.year" :class="selectClass" aria-label="年份">
            <option value="">所有年份</option>
            <option v-for="year in years" :key="year" :value="year">
                {{ year }}
            </option>
        </select>
        <div class="flex items-center gap-1">
            <input
                v-model="state.from"
                type="date"
                :max="state.to || undefined"
                :class="selectClass"
                aria-label="開始日期"
            />
            <span class="text-sm text-muted-foreground">~</span>
            <input
                v-model="state.to"
                type="date"
                :min="state.from || undefined"
                :class="selectClass"
                aria-label="結束日期"
            />
        </div>
        <select v-model="state.category" :class="selectClass" aria-label="類型">
            <option value="">所有類型</option>
            <option
                v-for="category in categories"
                :key="category.value"
                :value="category.value"
            >
                {{ category.label }}
            </option>
        </select>
        <select
            v-model="state.visibility"
            :class="selectClass"
            aria-label="公開狀態"
        >
            <option value="">公開與私人</option>
            <option value="public">只看公開</option>
            <option value="private">只看私人</option>
        </select>
        <select v-model="state.sort" :class="selectClass" aria-label="排序">
            <option
                v-for="option in SORT_OPTIONS"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <Button
            v-if="filtered"
            type="button"
            variant="ghost"
            size="sm"
            class="h-9"
            @click="clear"
        >
            <X /> 清除條件
        </Button>
        <div
            class="ml-auto flex h-9 overflow-hidden rounded-md border"
            role="group"
            aria-label="檢視方式"
        >
            <button
                v-for="option in [
                    { value: 'grid', label: '卡片', icon: LayoutGrid },
                    { value: 'list', label: '列表', icon: List },
                ] as const"
                :key="option.value"
                type="button"
                class="inline-flex items-center gap-1 px-3 text-sm transition-colors"
                :class="
                    view === option.value
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                "
                :aria-pressed="view === option.value"
                @click="view = option.value"
            >
                <component :is="option.icon" class="size-4" />
                {{ option.label }}
            </button>
        </div>
        <TagFilter v-model="state.tags" :options="tags" class="basis-full" />
    </div>
</template>

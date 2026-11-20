import type { StatsFilter } from '@/types';

/** 勝率的預設條件：全部公開比賽（單打雙打一律分開算） */
export const DEFAULT_STATS_FILTER: StatsFilter = {
    source: 'all',
    year: null,
    category: null,
    stage: null,
    play_style: null,
    opponent: null,
    tags: [],
};

/** 網址只帶跟預設不同的條件 */
export function statsQuery(
    filter: StatsFilter,
): Record<string, string | number | string[]> {
    return Object.fromEntries(
        Object.entries(filter).filter(
            ([key, value]) =>
                value !== null &&
                value !== '' &&
                !(Array.isArray(value) && value.length === 0) &&
                value !== DEFAULT_STATS_FILTER[key as keyof StatsFilter],
        ),
    ) as Record<string, string | number | string[]>;
}

import type { Option, TournamentCard } from '@/types';

/** 後台「我的賽事」的篩選與排序（資料已經全部載入，直接在前端處理） */
export type TournamentListState = {
    keyword: string;
    year: string;
    category: string;
    visibility: '' | 'public' | 'private';
    /** 日期區間（YYYY-MM-DD），只要賽期有重疊就算 */
    from: string;
    to: string;
    /** 參賽項目要同時有這些標籤 */
    tags: string[];
    sort: TournamentSort;
};

export type TournamentSort =
    | 'date_desc'
    | 'date_asc'
    | 'title'
    | 'win_rate'
    | 'matches';

export type TournamentView = 'grid' | 'list';

export const SORT_OPTIONS: { value: TournamentSort; label: string }[] = [
    { value: 'date_desc', label: '日期：新到舊' },
    { value: 'date_asc', label: '日期：舊到新' },
    { value: 'title', label: '名稱' },
    { value: 'win_rate', label: '單打勝率高到低' },
    { value: 'matches', label: '單打場次多到少' },
];

export const DEFAULT_LIST_STATE: TournamentListState = {
    keyword: '',
    year: '',
    category: '',
    visibility: '',
    from: '',
    to: '',
    tags: [],
    sort: 'date_desc',
};

export function isFiltered(state: TournamentListState): boolean {
    return (
        state.keyword.trim() !== '' ||
        state.year !== '' ||
        state.category !== '' ||
        state.visibility !== '' ||
        state.from !== '' ||
        state.to !== '' ||
        state.tags.length > 0
    );
}

export function yearOptions(list: TournamentCard[]): string[] {
    return [...new Set(list.map((t) => t.starts_on.slice(0, 4)))].sort((a, b) =>
        b.localeCompare(a),
    );
}

/** 列表裡所有參賽項目用過的標籤 */
export function tagOptions(list: TournamentCard[]): string[] {
    return [
        ...new Set(list.flatMap((t) => t.entries.flatMap((e) => e.tags))),
    ].sort((a, b) => a.localeCompare(b, 'zh-Hant'));
}

export function categoryOptions(list: TournamentCard[]): Option[] {
    const seen = new Map<string, string>();
    for (const t of list) {
        seen.set(t.category, t.category_label);
    }
    return [...seen].map(([value, label]) => ({ value, label }));
}

function singlesMatches(t: TournamentCard): number {
    return (t.wins ?? 0) + (t.losses ?? 0);
}

/** 沒打單打的排在最後 */
function singlesWinRate(t: TournamentCard): number {
    const total = singlesMatches(t);
    return total === 0 ? -1 : (t.wins ?? 0) / total;
}

const byDateDesc = (a: TournamentCard, b: TournamentCard) =>
    b.starts_on.localeCompare(a.starts_on) || b.id - a.id;

const COMPARATORS: Record<
    TournamentSort,
    (a: TournamentCard, b: TournamentCard) => number
> = {
    date_desc: byDateDesc,
    date_asc: (a, b) => -byDateDesc(a, b),
    title: (a, b) => a.title.localeCompare(b.title, 'zh-Hant'),
    win_rate: (a, b) =>
        singlesWinRate(b) - singlesWinRate(a) ||
        singlesMatches(b) - singlesMatches(a) ||
        byDateDesc(a, b),
    matches: (a, b) =>
        singlesMatches(b) - singlesMatches(a) || byDateDesc(a, b),
};

export function applyListState(
    list: TournamentCard[],
    state: TournamentListState,
): TournamentCard[] {
    const keyword = state.keyword.trim().toLowerCase();

    return list
        .filter((t) => {
            if (state.year && !t.starts_on.startsWith(state.year)) {
                return false;
            }
            if (state.category && t.category !== state.category) {
                return false;
            }
            if (state.visibility === 'public' && !t.is_public) {
                return false;
            }
            if (state.visibility === 'private' && t.is_public) {
                return false;
            }
            if (state.from && (t.ends_on ?? t.starts_on) < state.from) {
                return false;
            }
            if (state.to && t.starts_on > state.to) {
                return false;
            }
            if (
                state.tags.length &&
                !t.entries.some((e) =>
                    state.tags.every((tag) => e.tags.includes(tag)),
                )
            ) {
                return false;
            }
            if (keyword) {
                const haystack = [
                    t.title,
                    t.venue,
                    t.result_label,
                    t.team_name,
                    ...t.roster,
                    ...t.entries.flatMap((e) => [
                        e.name,
                        e.team_name,
                        e.result,
                        ...e.tags,
                    ]),
                ]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                return haystack.includes(keyword);
            }
            return true;
        })
        .sort(COMPARATORS[state.sort]);
}

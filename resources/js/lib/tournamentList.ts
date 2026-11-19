import type { Option, TournamentCard } from '@/types';

/** 後台「我的賽事」的篩選與排序（資料已經全部載入，直接在前端處理） */
export type TournamentListState = {
    keyword: string;
    year: string;
    category: string;
    visibility: '' | 'public' | 'private';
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
    sort: 'date_desc',
};

export function isFiltered(state: TournamentListState): boolean {
    return (
        state.keyword.trim() !== '' ||
        state.year !== '' ||
        state.category !== '' ||
        state.visibility !== ''
    );
}

export function yearOptions(list: TournamentCard[]): string[] {
    return [...new Set(list.map((t) => t.starts_on.slice(0, 4)))].sort((a, b) =>
        b.localeCompare(a),
    );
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
            if (keyword) {
                const haystack = [t.title, t.venue, t.result_label, t.team_name]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                return haystack.includes(keyword);
            }
            return true;
        })
        .sort(COMPARATORS[state.sort]);
}

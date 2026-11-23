import type { MatchFormat, Matchup, TeamTie, TournamentDetail } from '@/types';

/** 逐局小分輸入框用字串，送出時再轉數字 */
export type GameRow = [string, string];

/** 雙打兩位選手分開輸入，送出時用「 / 」接成一個字串（資料庫仍存一欄） */
export type NamePair = [string, string];

export const NAME_SEPARATOR = ' / ';

/** 對手打法四區：持拍手、持拍方式、正手配置、反手配置（正反手可以是預設值或自訂文字） */
export type OpponentStyleForm = {
    hand: string;
    grip: string;
    forehand: string;
    backhand: string;
};

export const blankStyle = (): OpponentStyleForm => ({
    hand: '',
    grip: '',
    forehand: '',
    backhand: '',
});

export const styleIsEmpty = (s: OpponentStyleForm) =>
    s.hand === '' &&
    s.grip === '' &&
    s.forehand.trim() === '' &&
    s.backhand.trim() === '';

export type MatchupForm = {
    key: number;
    rubber_no: number;
    /** 所屬參賽項目的 key（個人對戰才用；團體賽的點跟著團體對決） */
    entry_key: number | null;
    format: MatchFormat;
    stage: string;
    involves_owner: boolean;
    /** 本人出賽時只用 [0]（搭檔）；不是本人出賽時單打用 [0]、雙打用兩格 */
    partners: NamePair;
    /** 單打只用 [0]，雙打用兩格 */
    opponents: NamePair;
    /** 對手打法（雙打是第一位對手）；沒選是空字串 */
    style: OpponentStyleForm;
    /** 雙打第二位對手的打法 */
    second_style: OpponentStyleForm;
    our_games: number | null;
    their_games: number | null;
    /** 比分不詳：不填局數，只記勝負（won） */
    score_unknown: boolean;
    won: boolean | null;
    game_scores: GameRow[];
    notes: string;
    /** 只是畫面狀態：展開編輯或收合成一列，不會送出 */
    expanded: boolean;
};

export type TeamTieForm = {
    key: number;
    entry_key: number | null;
    opponent_team: string;
    /** 對手名單；填各點的對方選手時從這裡選 */
    opponent_roster: string[];
    stage: string;
    points_manual: boolean;
    our_points: number | null;
    their_points: number | null;
    notes: string;
    rubbers: MatchupForm[];
    expanded: boolean;
};

/** 參賽項目：同一場賽事參加的一個組別，各自記隊名、成績與標籤 */
export type EntryForm = {
    key: number;
    name: string;
    team_name: string;
    result: string;
    tags: string[];
};

export type TournamentFormData = {
    title: string;
    starts_on: string;
    ends_on: string;
    venue: string;
    /** 參賽選手名單，一行一位（也接受逗號、頓號分隔） */
    /** 參賽選手名單，一位一筆；填每一點的我方選手時從這裡選 */
    roster: string[];
    entries: EntryForm[];
    summary: string;
    is_public: boolean;
    /** 編輯時載入當下的版本；共編時用來偵測別人先存過檔 */
    lock_version: number | null;
    matchups: MatchupForm[];
    team_ties: TeamTieForm[];
};

let nextKey = 1;
export const newKey = () => nextKey++;

export function blankEntry(): EntryForm {
    return { key: newKey(), name: '', team_name: '', result: '', tags: [] };
}

export function blankMatchup(
    rubberNo = 1,
    entryKey: number | null = null,
): MatchupForm {
    return {
        key: newKey(),
        rubber_no: rubberNo,
        entry_key: entryKey,
        format: 'singles',
        stage: '',
        involves_owner: true,
        partners: ['', ''],
        opponents: ['', ''],
        style: blankStyle(),
        second_style: blankStyle(),
        our_games: null,
        their_games: null,
        score_unknown: false,
        won: null,
        game_scores: [],
        notes: '',
        expanded: true,
    };
}

export function blankTeamTie(entryKey: number | null = null): TeamTieForm {
    return {
        key: newKey(),
        entry_key: entryKey,
        opponent_team: '',
        opponent_roster: [],
        stage: '',
        points_manual: false,
        our_points: null,
        their_points: null,
        notes: '',
        rubbers: [],
        expanded: true,
    };
}

function splitPair(value: string | null, split: boolean): NamePair {
    const text = value?.trim() ?? '';
    if (!split) {
        return [text, ''];
    }
    const [first, ...rest] = text.split(/\s*\/\s*/);
    return [first ?? '', rest.join(NAME_SEPARATOR)];
}

function joinPair(pair: NamePair): string {
    return pair
        .map((name) => name.trim())
        .filter((name) => name !== '')
        .join(NAME_SEPARATOR);
}

export function opponentText(m: MatchupForm): string {
    return m.format === 'doubles'
        ? joinPair(m.opponents)
        : m.opponents[0].trim();
}

/** 存進 teammates 欄位的字串：本人出賽時是搭檔，不是本人時是我方出賽選手 */
export function teammatesText(m: MatchupForm): string {
    if (m.involves_owner) {
        return m.format === 'doubles' ? m.partners[0].trim() : '';
    }
    return m.format === 'doubles' ? joinPair(m.partners) : m.partners[0].trim();
}

/** 收合列顯示的我方選手 */
export function ourSideText(m: MatchupForm, ownerName: string): string {
    if (!m.involves_owner) {
        return teammatesText(m);
    }
    const partner = teammatesText(m);
    return partner ? `${ownerName}${NAME_SEPARATOR}${partner}` : ownerName;
}

export function matchWon(m: MatchupForm): boolean | null {
    if (m.score_unknown) {
        return m.won;
    }
    if (
        m.our_games === null ||
        m.their_games === null ||
        m.our_games === m.their_games
    ) {
        return null;
    }
    return m.our_games > m.their_games;
}

export function matchHasContent(m: MatchupForm): boolean {
    return (
        [...m.partners, ...m.opponents].some((name) => name.trim() !== '') ||
        m.our_games !== null ||
        m.their_games !== null ||
        (m.score_unknown && m.won !== null) ||
        !styleIsEmpty(m.style) ||
        !styleIsEmpty(m.second_style) ||
        m.notes.trim() !== '' ||
        m.game_scores.some(([a, b]) => a !== '' || b !== '')
    );
}

/** 資料庫的項目 id → 表單裡的項目 key */
type EntryKeys = Map<number, number>;

function entryKeyOf(keys: EntryKeys, id: number | null): number | null {
    return id === null ? null : (keys.get(id) ?? null);
}

function matchupFromModel(m: Matchup, keys: EntryKeys): MatchupForm {
    const doubles = m.format === 'doubles';
    return {
        key: newKey(),
        rubber_no: m.rubber_no ?? 1,
        entry_key: entryKeyOf(keys, m.entry_id),
        format: m.format,
        stage: m.stage ?? '',
        involves_owner: m.involves_owner,
        partners: splitPair(m.teammates, doubles && !m.involves_owner),
        opponents: splitPair(m.opponent_name, doubles),
        style: {
            hand: m.opponent_hand ?? '',
            grip: m.opponent_grip ?? '',
            forehand: m.opponent_forehand ?? '',
            backhand: m.opponent_backhand ?? '',
        },
        second_style: {
            hand: m.second_opponent_hand ?? '',
            grip: m.second_opponent_grip ?? '',
            forehand: m.second_opponent_forehand ?? '',
            backhand: m.second_opponent_backhand ?? '',
        },
        our_games: m.our_games,
        their_games: m.their_games,
        // 未記錄的點（勝負也是 null）不算比分不詳
        score_unknown: m.our_games === null && m.won !== null,
        won: m.won,
        game_scores: m.game_scores.map(([a, b]) => [String(a), String(b)]),
        notes: m.notes ?? '',
        expanded: false,
    };
}

function teamTieFromModel(t: TeamTie, keys: EntryKeys): TeamTieForm {
    return {
        key: newKey(),
        entry_key: entryKeyOf(keys, t.entry_id),
        opponent_team: t.opponent_team,
        opponent_roster: [...t.opponent_roster],
        stage: t.stage ?? '',
        points_manual: t.points_manual,
        our_points: t.our_points,
        their_points: t.their_points,
        notes: t.notes ?? '',
        rubbers: t.rubbers.map((r) => matchupFromModel(r, keys)),
        expanded: false,
    };
}

export function formFromTournament(t?: TournamentDetail): TournamentFormData {
    if (!t) {
        return {
            title: '',
            starts_on: new Date().toLocaleDateString('sv-SE'),
            ends_on: '',
            venue: '',
            roster: [],
            // 新賽事預設一個空白項目，只打一個組別時填這一列就好
            entries: [blankEntry()],
            summary: '',
            is_public: true,
            lock_version: null,
            matchups: [],
            team_ties: [],
        };
    }

    const keys: EntryKeys = new Map();
    const entries = t.entries.map((e) => {
        const key = newKey();
        keys.set(e.id, key);
        return {
            key,
            name: e.name,
            team_name: e.team_name ?? '',
            result: e.result ?? '',
            tags: [...e.tags],
        };
    });

    return {
        title: t.title,
        starts_on: t.starts_on,
        ends_on: t.ends_on ?? '',
        venue: t.venue ?? '',
        roster: [...t.roster],
        entries,
        summary: t.summary ?? '',
        is_public: t.is_public,
        lock_version: t.lock_version,
        matchups: t.matchups.map((m) => matchupFromModel(m, keys)),
        team_ties: t.team_ties.map((tie) => teamTieFromModel(tie, keys)),
    };
}

/** 名單最多幾位（和後端 TournamentRequest::MAX_ROSTER 一致） */
export const MAX_ROSTER = 40;

/** 名單去掉空白與重複 */
function cleanRoster(names: string[]): string[] {
    return [
        ...new Set(names.map((name) => name.trim()).filter((name) => name)),
    ];
}

function emptyToNull(value: string): string | null {
    const trimmed = value.trim();
    return trimmed === '' ? null : trimmed;
}

/** 逐局小分整列空白就略過；只要有任何一格有填就整批送出，讓後端檢查 */
function gameScoresPayload(rows: GameRow[]): number[][] {
    const filled = rows.filter(([a, b]) => a.trim() !== '' || b.trim() !== '');
    return filled.map(([a, b]) => [Number(a), Number(b)]);
}

/** 只有雙打送第二位對手的打法；單打一律清空 */
function secondStylePayload(m: MatchupForm) {
    const s = m.format === 'doubles' ? m.second_style : blankStyle();
    return {
        second_opponent_hand: s.hand || null,
        second_opponent_grip: s.grip || null,
        second_opponent_forehand: emptyToNull(s.forehand),
        second_opponent_backhand: emptyToNull(s.backhand),
    };
}

function matchupPayload(m: MatchupForm) {
    return {
        rubber_no: m.rubber_no,
        entry_key: m.entry_key,
        format: m.format,
        stage: emptyToNull(m.stage),
        involves_owner: m.involves_owner,
        teammates: emptyToNull(teammatesText(m)),
        opponent_name: opponentText(m),
        opponent_hand: m.style.hand || null,
        opponent_grip: m.style.grip || null,
        opponent_forehand: emptyToNull(m.style.forehand),
        opponent_backhand: emptyToNull(m.style.backhand),
        ...secondStylePayload(m),
        our_games: m.score_unknown ? null : m.our_games,
        their_games: m.score_unknown ? null : m.their_games,
        won: m.score_unknown ? m.won : null,
        game_scores: m.score_unknown ? [] : gameScoresPayload(m.game_scores),
        notes: emptyToNull(m.notes),
    };
}

/** 團體賽沒記到的點：什麼都沒填，存檔後在賽事頁顯示「未記錄」 */
export function isBlankRubber(m: MatchupForm): boolean {
    return (
        opponentText(m) === '' &&
        teammatesText(m) === '' &&
        m.stage.trim() === '' &&
        m.our_games === null &&
        m.their_games === null &&
        m.won === null &&
        styleIsEmpty(m.style) &&
        styleIsEmpty(m.second_style) &&
        m.game_scores.every(([a, b]) => a.trim() === '' && b.trim() === '') &&
        m.notes.trim() === ''
    );
}

export function toPayload(data: TournamentFormData) {
    return {
        title: data.title.trim(),
        starts_on: data.starts_on,
        ends_on: data.ends_on || null,
        venue: emptyToNull(data.venue),
        roster: cleanRoster(data.roster),
        // 整列空白又沒有對戰指向的項目略過；名稱留白的由後端補「項目不詳」
        entries: data.entries
            .filter(
                (e) =>
                    [e.name, e.team_name, e.result].some((v) => v.trim()) ||
                    e.tags.length ||
                    [...data.matchups, ...data.team_ties].some(
                        (item) => item.entry_key === e.key,
                    ),
            )
            .map((e) => ({
                key: e.key,
                name: e.name.trim(),
                team_name: emptyToNull(e.team_name),
                result: emptyToNull(e.result),
                tags: e.tags,
            })),
        summary: emptyToNull(data.summary),
        is_public: data.is_public,
        lock_version: data.lock_version,
        matchups: data.matchups.map(matchupPayload),
        team_ties: data.team_ties.map((t) => ({
            entry_key: t.entry_key,
            opponent_team: t.opponent_team.trim(),
            opponent_roster: cleanRoster(t.opponent_roster),
            stage: emptyToNull(t.stage),
            points_manual: t.points_manual,
            our_points: t.points_manual ? t.our_points : null,
            their_points: t.points_manual ? t.their_points : null,
            notes: emptyToNull(t.notes),
            rubbers: t.rubbers.map(matchupPayload),
        })),
    };
}

export const ENTRY_SUGGESTIONS = [
    '大專男單',
    '大專女單',
    '大專男雙',
    '大專女雙',
    '大專混雙',
    '大專男團',
    '大專女團',
    '社會單打',
    '社會雙打',
    '社會團體',
    '校友團體',
];

/** 列表上的標題：有參賽項目就接在後面，例如「個人對戰 1 · 大專男單」 */
export function withEntry(
    title: string,
    entries: EntryForm[],
    key: number | null,
): string {
    const name = entries.find((e) => e.key === key)?.name.trim();
    return name ? `${title} · ${name}` : title;
}

export const STAGE_SUGGESTIONS = [
    '小組循環賽',
    '64強',
    '32強',
    '16強',
    '八強',
    '四強',
    '準決賽',
    '決賽',
    '季軍戰',
];

export const RESULT_SUGGESTIONS = [
    '冠軍',
    '亞軍',
    '季軍',
    '殿軍',
    '四強',
    '八強',
    '十六強',
    '三十二強',
    '小組賽止步',
];

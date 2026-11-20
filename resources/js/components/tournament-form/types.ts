import type { MatchFormat, Matchup, TeamTie, TournamentDetail } from '@/types';

/** 逐局小分輸入框用字串，送出時再轉數字 */
export type GameRow = [string, string];

/** 雙打兩位選手分開輸入，送出時用「 / 」接成一個字串（資料庫仍存一欄） */
export type NamePair = [string, string];

export const NAME_SEPARATOR = ' / ';

export type MatchupForm = {
    key: number;
    rubber_no: number;
    format: MatchFormat;
    stage: string;
    involves_owner: boolean;
    /** 本人出賽時只用 [0]（搭檔）；不是本人出賽時單打用 [0]、雙打用兩格 */
    partners: NamePair;
    /** 單打只用 [0]，雙打用兩格 */
    opponents: NamePair;
    play_styles: string[];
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
    opponent_team: string;
    stage: string;
    points_manual: boolean;
    our_points: number | null;
    their_points: number | null;
    notes: string;
    rubbers: MatchupForm[];
    expanded: boolean;
};

export type TournamentFormData = {
    title: string;
    starts_on: string;
    ends_on: string;
    venue: string;
    category: string;
    result_label: string;
    team_name: string;
    summary: string;
    is_public: boolean;
    /** 編輯時載入當下的版本；共編時用來偵測別人先存過檔 */
    lock_version: number | null;
    matchups: MatchupForm[];
    team_ties: TeamTieForm[];
};

let nextKey = 1;
export const newKey = () => nextKey++;

export function blankMatchup(rubberNo = 1): MatchupForm {
    return {
        key: newKey(),
        rubber_no: rubberNo,
        format: 'singles',
        stage: '',
        involves_owner: true,
        partners: ['', ''],
        opponents: ['', ''],
        play_styles: [],
        our_games: null,
        their_games: null,
        score_unknown: false,
        won: null,
        game_scores: [],
        notes: '',
        expanded: true,
    };
}

export function blankTeamTie(): TeamTieForm {
    return {
        key: newKey(),
        opponent_team: '',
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
        m.play_styles.length > 0 ||
        m.notes.trim() !== '' ||
        m.game_scores.some(([a, b]) => a !== '' || b !== '')
    );
}

function matchupFromModel(m: Matchup): MatchupForm {
    const doubles = m.format === 'doubles';
    return {
        key: newKey(),
        rubber_no: m.rubber_no ?? 1,
        format: m.format,
        stage: m.stage ?? '',
        involves_owner: m.involves_owner,
        partners: splitPair(m.teammates, doubles && !m.involves_owner),
        opponents: splitPair(m.opponent_name, doubles),
        play_styles: [...m.play_styles],
        our_games: m.our_games,
        their_games: m.their_games,
        score_unknown: m.our_games === null,
        won: m.won,
        game_scores: m.game_scores.map(([a, b]) => [String(a), String(b)]),
        notes: m.notes ?? '',
        expanded: false,
    };
}

function teamTieFromModel(t: TeamTie): TeamTieForm {
    return {
        key: newKey(),
        opponent_team: t.opponent_team,
        stage: t.stage ?? '',
        points_manual: t.points_manual,
        our_points: t.our_points,
        their_points: t.their_points,
        notes: t.notes ?? '',
        rubbers: t.rubbers.map(matchupFromModel),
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
            category: 'singles',
            result_label: '',
            team_name: '',
            summary: '',
            is_public: true,
            lock_version: null,
            matchups: [],
            team_ties: [],
        };
    }

    return {
        title: t.title,
        starts_on: t.starts_on,
        ends_on: t.ends_on ?? '',
        venue: t.venue ?? '',
        category: t.category,
        result_label: t.result_label ?? '',
        team_name: t.team_name ?? '',
        summary: t.summary ?? '',
        is_public: t.is_public,
        lock_version: t.lock_version,
        matchups: t.matchups.map(matchupFromModel),
        team_ties: t.team_ties.map(teamTieFromModel),
    };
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

function matchupPayload(m: MatchupForm) {
    return {
        rubber_no: m.rubber_no,
        format: m.format,
        stage: emptyToNull(m.stage),
        involves_owner: m.involves_owner,
        teammates: emptyToNull(teammatesText(m)),
        opponent_name: opponentText(m),
        play_styles: m.play_styles,
        our_games: m.score_unknown ? null : m.our_games,
        their_games: m.score_unknown ? null : m.their_games,
        won: m.score_unknown ? m.won : null,
        game_scores: m.score_unknown ? [] : gameScoresPayload(m.game_scores),
        notes: emptyToNull(m.notes),
    };
}

/** 調整點數時先建好、但還沒填任何東西的點次 */
function isBlankRubber(m: MatchupForm): boolean {
    return (
        opponentText(m) === '' &&
        teammatesText(m) === '' &&
        m.our_games === null &&
        m.their_games === null &&
        m.won === null &&
        m.game_scores.every(([a, b]) => a.trim() === '' && b.trim() === '') &&
        m.notes.trim() === ''
    );
}

/**
 * 送出前把空白的點次拿掉（直接改表單，錯誤訊息的索引才會和畫面上的點次對得上）。
 * 只記得部分點次時，不必為了沒填的點次卡住存檔。
 */
export function pruneBlankRubbers(data: TournamentFormData): void {
    for (const tie of data.team_ties) {
        tie.rubbers = tie.rubbers.filter((r) => !isBlankRubber(r));
    }
}

export function toPayload(data: TournamentFormData) {
    return {
        title: data.title.trim(),
        starts_on: data.starts_on,
        ends_on: data.ends_on || null,
        venue: emptyToNull(data.venue),
        category: data.category,
        result_label: emptyToNull(data.result_label),
        team_name: emptyToNull(data.team_name),
        summary: emptyToNull(data.summary),
        is_public: data.is_public,
        lock_version: data.lock_version,
        matchups: data.matchups.map(matchupPayload),
        team_ties: data.team_ties.map((t) => ({
            opponent_team: t.opponent_team.trim(),
            stage: emptyToNull(t.stage),
            points_manual: t.points_manual,
            our_points: t.points_manual ? t.our_points : null,
            their_points: t.points_manual ? t.their_points : null,
            notes: emptyToNull(t.notes),
            rubbers: t.rubbers.map(matchupPayload),
        })),
    };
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

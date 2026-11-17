import type { MatchFormat, Matchup, TeamTie, TournamentDetail } from '@/types';

/** 逐局小分輸入框用字串，送出時再轉數字 */
export type GameRow = [string, string];

export type MatchupForm = {
    key: number;
    rubber_no: number;
    format: MatchFormat;
    stage: string;
    involves_owner: boolean;
    teammates: string;
    opponent_name: string;
    play_styles: string[];
    our_games: number | null;
    their_games: number | null;
    game_scores: GameRow[];
    notes: string;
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
};

export type TournamentFormData = {
    title: string;
    starts_on: string;
    ends_on: string;
    venue: string;
    category: string;
    result_label: string;
    summary: string;
    is_public: boolean;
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
        teammates: '',
        opponent_name: '',
        play_styles: [],
        our_games: null,
        their_games: null,
        game_scores: [],
        notes: '',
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
    };
}

function matchupFromModel(m: Matchup): MatchupForm {
    return {
        key: newKey(),
        rubber_no: m.rubber_no ?? 1,
        format: m.format,
        stage: m.stage ?? '',
        involves_owner: m.involves_owner,
        teammates: m.teammates ?? '',
        opponent_name: m.opponent_name,
        play_styles: [...m.play_styles],
        our_games: m.our_games,
        their_games: m.their_games,
        game_scores: m.game_scores.map(([a, b]) => [String(a), String(b)]),
        notes: m.notes ?? '',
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
            summary: '',
            is_public: true,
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
        summary: t.summary ?? '',
        is_public: t.is_public,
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
        // 本人出賽的單打沒有隊友
        teammates:
            m.involves_owner && m.format === 'singles'
                ? null
                : emptyToNull(m.teammates),
        opponent_name: m.opponent_name.trim(),
        play_styles: m.play_styles,
        our_games: m.our_games,
        their_games: m.their_games,
        game_scores: gameScoresPayload(m.game_scores),
        notes: emptyToNull(m.notes),
    };
}

export function toPayload(data: TournamentFormData) {
    return {
        title: data.title.trim(),
        starts_on: data.starts_on,
        ends_on: data.ends_on || null,
        venue: emptyToNull(data.venue),
        category: data.category,
        result_label: emptyToNull(data.result_label),
        summary: emptyToNull(data.summary),
        is_public: data.is_public,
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

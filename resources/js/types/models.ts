export type Option = { value: string; label: string };

export type MatchFormat = 'singles' | 'doubles';

export type TournamentEntry = {
    id: number;
    name: string;
    team_name: string | null;
    result: string | null;
    tags: string[];
};

export type Matchup = {
    id: number;
    rubber_no: number | null;
    /** 所屬參賽項目；團體賽的點跟著團體對決 */
    entry_id: number | null;
    format: MatchFormat;
    format_label: string;
    stage: string | null;
    involves_owner: boolean;
    teammates: string | null;
    /** 團體賽未記錄的點是 null */
    opponent_name: string | null;
    /** 對手打法：持拍手（right／left）、正反手配置（預設值或自訂文字） */
    opponent_hand: string | null;
    /** shakehand／penhold／other */
    opponent_grip: string | null;
    opponent_forehand: string | null;
    opponent_backhand: string | null;
    /** 例如 ['左手', '正手平面', '反手長顆'] */
    play_style_labels: string[];
    /** 雙打第二位對手的打法，四欄同上 */
    second_opponent_hand: string | null;
    second_opponent_grip: string | null;
    second_opponent_forehand: string | null;
    second_opponent_backhand: string | null;
    second_play_style_labels: string[];
    /** 比分不詳時兩個都是 null，只看 won */
    our_games: number | null;
    their_games: number | null;
    game_scores: [number, number][];
    notes: string | null;
    /** 團體賽未記錄的點是 null */
    won: boolean | null;
};

export type TeamTie = {
    id: number;
    entry_id: number | null;
    opponent_team: string;
    /** 對手名單 */
    opponent_roster: string[];
    stage: string | null;
    our_points: number;
    their_points: number;
    points_manual: boolean;
    notes: string | null;
    won: boolean | null;
    rubbers: Matchup[];
};

export type TournamentDocument = {
    id: number;
    name: string;
    size: number;
    mime_type: string;
    /** 公開賽事頁是否列出、訪客能否下載 */
    is_public: boolean;
    url: string;
    uploaded_at: string | null;
};

export type Photo = {
    id: number;
    url: string;
    thumb_url: string;
    width: number;
    height: number;
    caption: string | null;
};

export type PlayerSummary = {
    username: string;
    name: string;
    avatar: string | null;
};

export type TournamentCard = {
    id: number;
    title: string;
    starts_on: string;
    ends_on: string | null;
    venue: string | null;
    /** 參賽選手名單 */
    roster: string[];
    /** 參賽項目（同一場打多個組別時，各自的隊名、成績與標籤） */
    entries: TournamentEntry[];
    is_public: boolean;
    cover_thumb_url: string | null;
    cover_url: string | null;
    /** 本人出賽的單打勝敗 */
    wins: number | null;
    losses: number | null;
    doubles_wins: number | null;
    doubles_losses: number | null;
    user?: PlayerSummary;
};

export type TournamentDetail = TournamentCard & {
    summary: string | null;
    summary_html: string | null;
    cover_photo_id: number | null;
    lock_version: number;
    matchups: Matchup[];
    team_ties: TeamTie[];
    photos: Photo[];
    /** 編輯者看得到全部；其他人只有公開的 */
    documents: TournamentDocument[];
};

export type WinLossRecord = {
    matches: number;
    wins: number;
    losses: number;
    win_rate: number | null;
    games_won: number;
    games_lost: number;
};

/** 單打、雙打分開計算 */
export type CareerStats = {
    tournaments: number;
    singles: WinLossRecord;
    doubles: WinLossRecord;
};

export type StatsFilter = {
    source: 'all' | 'individual' | 'team';
    year: number | null;
    stage: string | null;
    play_style: string | null;
    opponent: string | null;
    /** 參賽項目要同時有這些標籤 */
    tags: string[];
};

export type OptionGroup = { label: string; options: Option[] };

/** 編輯表單的對手打法選項 */
export type PlayStyleOptions = {
    hands: Option[];
    grips: Option[];
    rubbers: Option[];
};

export type StatsOptions = {
    /** 依持拍手、持拍方式、正手配置、反手配置分組，值是「區:值」 */
    play_styles: OptionGroup[];
    stages: string[];
    tags: string[];
};

export type FormOptions = {
    /** 賽事擁有者用過的所有標籤 */
    tagLibrary: string[];
    formats: Option[];
    playStyles: PlayStyleOptions;
};

export type Option = { value: string; label: string };

export type MatchFormat = 'singles' | 'doubles';

export type Matchup = {
    id: number;
    rubber_no: number | null;
    format: MatchFormat;
    format_label: string;
    stage: string | null;
    involves_owner: boolean;
    teammates: string | null;
    opponent_name: string;
    play_styles: string[];
    play_style_labels: string[];
    our_games: number;
    their_games: number;
    game_scores: [number, number][];
    notes: string | null;
    won: boolean;
};

export type TeamTie = {
    id: number;
    opponent_team: string;
    stage: string | null;
    our_points: number;
    their_points: number;
    points_manual: boolean;
    notes: string | null;
    won: boolean | null;
    rubbers: Matchup[];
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
    category: string;
    category_label: string;
    result_label: string | null;
    is_public: boolean;
    cover_thumb_url: string | null;
    cover_url: string | null;
    wins: number | null;
    losses: number | null;
    user?: PlayerSummary;
};

export type TournamentDetail = TournamentCard & {
    summary: string | null;
    summary_html: string | null;
    cover_photo_id: number | null;
    matchups: Matchup[];
    team_ties: TeamTie[];
    photos: Photo[];
};

export type CareerStats = {
    tournaments: number;
    matches: number;
    wins: number;
    losses: number;
    win_rate: number | null;
};

export type FormOptions = {
    categories: Option[];
    formats: Option[];
    playStyles: Option[];
};

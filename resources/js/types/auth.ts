export type User = {
    id: number;
    username: string;
    name: string;
    email: string;
    avatar?: string | null;
    bio?: string | null;
    blade?: string | null;
    forehand_rubber?: string | null;
    backhand_rubber?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};

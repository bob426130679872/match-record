import type { TournamentEntry } from '@/types';

/**
 * 列表與賽事頁上的成績徽章：有參賽項目成績就每個項目一個（「大專男團 冠軍」），
 * 否則用整體的最終成績。
 */
export function resultBadges(t: {
    result_label: string | null;
    entries: TournamentEntry[];
}): string[] {
    const rows = t.entries
        .filter((e) => e.result)
        .map((e) => `${e.name} ${e.result}`);
    if (rows.length) {
        return rows;
    }
    return t.result_label ? [t.result_label] : [];
}

/** 各參賽項目的隊名，例如「大專男團：台灣大學A」 */
export function entryTeamNames(entries: TournamentEntry[]): string[] {
    return entries
        .filter((e) => e.team_name)
        .map((e) => `${e.name}：${e.team_name}`);
}

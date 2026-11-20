import type { TournamentEntry } from '@/types';

/** 列表與賽事頁上的成績徽章：每個有成績的參賽項目一個，例如「大專男團 冠軍」 */
export function resultBadges(t: { entries: TournamentEntry[] }): string[] {
    return t.entries
        .filter((e) => e.result)
        .map((e) => `${e.name} ${e.result}`);
}

/** 各參賽項目的隊名，例如「大專男團：台灣大學A」 */
export function entryTeamNames(entries: TournamentEntry[]): string[] {
    return entries
        .filter((e) => e.team_name)
        .map((e) => `${e.name}：${e.team_name}`);
}

/** 參賽項目名稱，例如「大專男單、社會團體」 */
export function entryNames(entries: TournamentEntry[]): string {
    return entries.map((e) => e.name).join('、');
}

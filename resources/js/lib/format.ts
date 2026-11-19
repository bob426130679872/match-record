/**
 * 日期顯示：2026-04-10 → 2026/4/10；有結束日期時顯示區間（同年省略年份）。
 */
export function formatDateRange(start: string, end: string | null): string {
    const [sy, sm, sd] = start.split('-').map(Number);
    const startText = `${sy}/${sm}/${sd}`;

    if (!end || end === start) {
        return startText;
    }

    const [ey, em, ed] = end.split('-').map(Number);

    return ey === sy
        ? `${startText} – ${em}/${ed}`
        : `${startText} – ${ey}/${em}/${ed}`;
}

export function gameScoresText(scores: [number, number][]): string {
    return scores.map(([a, b]) => `${a}-${b}`).join(', ');
}

/** 1536 → 1.5 KB */
export function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    const units = ['KB', 'MB', 'GB'];
    let size = bytes / 1024;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }
    return `${size < 10 ? size.toFixed(1) : Math.round(size)} ${units[unit]}`;
}

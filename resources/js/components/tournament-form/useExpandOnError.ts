import { computed, watch } from 'vue';

/**
 * 送出後只要這一筆（含底下各點）有錯誤，就自動展開，免得錯誤藏在收合的列裡。
 */
export function useExpandOnError(
    errors: () => Record<string, string>,
    prefix: () => string,
    expand: () => void,
) {
    const hasError = computed(() => {
        const start = `${prefix()}.`;
        return Object.keys(errors()).some((key) => key.startsWith(start));
    });

    watch(
        hasError,
        (has) => {
            if (has) {
                expand();
            }
        },
        { immediate: true },
    );

    return hasError;
}

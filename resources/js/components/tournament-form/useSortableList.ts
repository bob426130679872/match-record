import Sortable from 'sortablejs';
import { watch, type Ref } from 'vue';

/**
 * 拖曳排序（SortableJS，手機觸控也能拖）。只能從 .drag-handle 拖，
 * 避免在輸入框裡選字時誤拖。陣列順序就是儲存的 sort_order。
 * 清單容器會隨收合／展開重建，所以盯著 ref，換元素就重新綁定。
 */
export function useSortableList<T>(
    el: Ref<HTMLElement | null>,
    list: () => T[],
    afterMove?: (items: T[]) => void,
) {
    watch(
        el,
        (target, _old, onCleanup) => {
            if (!target) {
                return;
            }

            const sortable = Sortable.create(target, {
                handle: '.drag-handle',
                animation: 150,
                ghostClass: 'opacity-40',
                onUpdate: (e) => {
                    const { oldIndex, newIndex } = e;
                    if (oldIndex === undefined || newIndex === undefined) {
                        return;
                    }
                    // SortableJS 已經搬了 DOM，先放回原位，交給 Vue 依陣列重新排
                    e.item.remove();
                    e.from.insertBefore(
                        e.item,
                        e.from.children[oldIndex] ?? null,
                    );

                    const items = list();
                    const [moved] = items.splice(oldIndex, 1);
                    items.splice(newIndex, 0, moved);
                    afterMove?.(items);
                },
            });

            onCleanup(() => sortable.destroy());
        },
        { immediate: true, flush: 'post' },
    );
}

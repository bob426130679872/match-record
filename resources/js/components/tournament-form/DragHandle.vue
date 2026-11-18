<script setup lang="ts">
import { GripVertical } from '@lucide/vue';

/** 拖曳排序的把手；清單用 SortableJS 的 handle: '.drag-handle' 只認這裡 */
</script>

<template>
    <span
        class="drag-handle inline-flex size-7 shrink-0 cursor-grab touch-none items-center justify-center rounded text-muted-foreground hover:bg-muted active:cursor-grabbing"
        title="拖曳調整順序"
        aria-hidden="true"
        @click.stop
    >
        <GripVertical class="size-4" />
    </span>
</template>

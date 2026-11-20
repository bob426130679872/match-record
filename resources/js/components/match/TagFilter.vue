<script setup lang="ts">
/**
 * 標籤篩選：點一下選取、再點一下取消。選多個時，參賽項目要同時有這些標籤才算。
 */
defineProps<{ options: string[] }>();
const selected = defineModel<string[]>({ required: true });

function toggle(tag: string) {
    selected.value = selected.value.includes(tag)
        ? selected.value.filter((t) => t !== tag)
        : [...selected.value, tag];
}
</script>

<template>
    <div
        v-if="options.length"
        class="flex flex-wrap items-center gap-1.5"
        role="group"
        aria-label="依標籤篩選"
    >
        <span class="text-sm text-muted-foreground">標籤</span>
        <button
            v-for="tag in options"
            :key="tag"
            type="button"
            class="rounded-full border px-2.5 py-0.5 text-sm transition-colors"
            :class="
                selected.includes(tag)
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'hover:bg-muted'
            "
            :aria-pressed="selected.includes(tag)"
            @click="toggle(tag)"
        >
            #{{ tag }}
        </button>
        <span v-if="selected.length > 1" class="text-xs text-muted-foreground"
            >同時符合所選標籤</span
        >
    </div>
</template>

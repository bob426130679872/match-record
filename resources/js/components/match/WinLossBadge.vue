<script setup lang="ts">
defineProps<{ won: boolean | null }>();
</script>

<template>
    <span
        class="inline-flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
        :class="
            won === null
                ? 'bg-muted text-muted-foreground'
                : won
                  ? 'bg-emerald-600 text-white'
                  : 'bg-rose-600 text-white'
        "
    >
        {{ won === null ? '—' : won ? '勝' : '敗' }}
    </span>
</template>

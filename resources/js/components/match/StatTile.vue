<script setup lang="ts">
defineProps<{ label: string; value: string | number }>();
</script>

<template>
    <div class="rounded-xl border bg-card p-4">
        <div class="text-sm text-muted-foreground">{{ label }}</div>
        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ value }}</div>
    </div>
</template>

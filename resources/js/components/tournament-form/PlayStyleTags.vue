<script setup lang="ts">
import type { Option } from '@/types';

defineProps<{ options: Option[] }>();
const model = defineModel<string[]>({ required: true });

function toggle(value: string) {
    model.value = model.value.includes(value)
        ? model.value.filter((v) => v !== value)
        : [...model.value, value];
}
</script>

<template>
    <div class="flex flex-wrap gap-1.5">
        <button
            v-for="option in options"
            :key="option.value"
            type="button"
            class="rounded-full border px-2.5 py-0.5 text-sm transition-colors"
            :class="
                model.includes(option.value)
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'hover:bg-accent'
            "
            :aria-pressed="model.includes(option.value)"
            @click="toggle(option.value)"
        >
            {{ option.label }}
        </button>
    </div>
</template>

<script setup lang="ts">
import { Input } from '@/components/ui/input';
import type { NamePair } from './types';

/** 雙打兩位選手各一格 */
const names = defineModel<NamePair>({ required: true });

defineProps<{
    id: string;
    label: string;
    placeholders: NamePair;
    required?: boolean;
    inputClass?: string;
}>();
</script>

<template>
    <div class="flex min-w-0 items-center gap-1.5">
        <Input
            :id="id"
            v-model="names[0]"
            :class="['min-w-0', inputClass]"
            :required="required"
            :placeholder="placeholders[0]"
            :aria-label="`${label}（第一位）`"
        />
        <span class="shrink-0 text-muted-foreground">/</span>
        <Input
            v-model="names[1]"
            :class="['min-w-0', inputClass]"
            :required="required"
            :placeholder="placeholders[1]"
            :aria-label="`${label}（第二位）`"
        />
    </div>
</template>

<script setup lang="ts">
import { Input } from '@/components/ui/input';
import type { NamePair } from './types';

/**
 * 雙打兩位選手各一格。欄位夠寬時並排，太窄就上下排，
 * 避免兩格擠到只看得到一個字。
 */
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
    <div class="@container min-w-0">
        <div
            class="grid gap-1.5 @xs:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] @xs:items-center"
        >
            <Input
                :id="id"
                v-model="names[0]"
                :class="inputClass"
                :required="required"
                :placeholder="placeholders[0]"
                :aria-label="`${label}（第一位）`"
            />
            <span class="hidden text-muted-foreground @xs:block">/</span>
            <Input
                v-model="names[1]"
                :class="inputClass"
                :required="required"
                :placeholder="placeholders[1]"
                :aria-label="`${label}（第二位）`"
            />
        </div>
    </div>
</template>

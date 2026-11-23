<script setup lang="ts">
import { Input } from '@/components/ui/input';
import PlayerPicker from './PlayerPicker.vue';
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
    /** 我方選手：有參賽選手名單時改用下拉選單 */
    fromRoster?: boolean;
    /** 改用這份名單下拉選（例如對手名單） */
    roster?: string[];
}>();
</script>

<template>
    <div class="@container min-w-0">
        <div
            class="grid gap-1.5 @xs:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] @xs:items-center"
        >
            <PlayerPicker
                v-if="fromRoster || roster"
                :names="roster"
                :id="id"
                v-model="names[0]"
                :input-class="inputClass"
                :placeholder="placeholders[0]"
                :aria-label="`${label}（第一位）`"
            />
            <Input
                v-else
                :id="id"
                v-model="names[0]"
                :class="inputClass"
                :required="required"
                :placeholder="placeholders[0]"
                :aria-label="`${label}（第一位）`"
            />
            <span class="hidden text-muted-foreground @xs:block">/</span>
            <PlayerPicker
                v-if="fromRoster || roster"
                :names="roster"
                v-model="names[1]"
                :input-class="inputClass"
                :placeholder="placeholders[1]"
                :aria-label="`${label}（第二位）`"
            />
            <Input
                v-else
                v-model="names[1]"
                :class="inputClass"
                :required="required"
                :placeholder="placeholders[1]"
                :aria-label="`${label}（第二位）`"
            />
        </div>
    </div>
</template>

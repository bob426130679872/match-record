<script setup lang="ts">
import { computed, ref } from 'vue';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { useRoster } from './useRoster';

/**
 * 我方選手：有參賽選手名單時用下拉選單挑，名單外的人選「其他」再手動輸入；
 * 沒有名單就是一般輸入框。
 */
const props = defineProps<{
    id?: string;
    placeholder?: string;
    ariaLabel?: string;
    required?: boolean;
    inputClass?: string;
    /** 指定名單（例如對手名單）；沒給就用賽事的參賽選手名單 */
    names?: string[];
}>();
const name = defineModel<string>({ required: true });

const OTHER = '__other__';
const ownRoster = useRoster();
const roster = computed(() => props.names ?? ownRoster.value);
/** 已經填了名單外的名字（例如舊資料），一打開就是手動輸入 */
const manual = ref(
    name.value.trim() !== '' && !roster.value.includes(name.value),
);

function pick(event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    if (value === OTHER) {
        manual.value = true;
        name.value = '';
    } else {
        name.value = value;
    }
}

function backToList() {
    manual.value = false;
    if (!roster.value.includes(name.value)) {
        name.value = '';
    }
}
</script>

<template>
    <select
        v-if="roster.length && !manual"
        :id="id"
        :value="roster.includes(name) ? name : ''"
        :required="required"
        :aria-label="ariaLabel"
        :class="
            cn(
                'h-9 w-full min-w-0 rounded-md border bg-background px-2 text-sm',
                name === '' && 'text-muted-foreground',
                props.inputClass,
            )
        "
        @change="pick"
    >
        <option value="">{{ placeholder ?? '選擇選手' }}</option>
        <option v-for="player in roster" :key="player" :value="player">
            {{ player }}
        </option>
        <option :value="OTHER">其他（手動輸入）</option>
    </select>
    <div v-else class="flex min-w-0 items-center gap-1">
        <Input
            :id="id"
            v-model="name"
            :class="cn('min-w-0', props.inputClass)"
            :required="required"
            :placeholder="placeholder"
            :aria-label="ariaLabel"
        />
        <button
            v-if="roster.length"
            type="button"
            class="shrink-0 text-xs text-muted-foreground underline-offset-2 hover:text-foreground hover:underline"
            @click="backToList"
        >
            從名單選
        </button>
    </div>
</template>

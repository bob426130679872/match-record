<script setup lang="ts">
import { computed, ref } from 'vue';
import type { PlayStyleOptions } from '@/types';
import type { OpponentStyleForm } from './types';

/**
 * 對手打法四區，各自單選，再點一次取消：
 * 持拍手（右手／左手）、持拍方式（橫板／直板／其他）、
 * 正手配置、反手配置（平面、短顆、中顆、長顆、Anti，或自訂文字）。
 */
const props = defineProps<{ options: PlayStyleOptions }>();
const style = defineModel<OpponentStyleForm>({ required: true });

type RubberSide = 'forehand' | 'backhand';

const SIDES: { key: RubberSide; label: string }[] = [
    { key: 'forehand', label: '正手配置' },
    { key: 'backhand', label: '反手配置' },
];

const presetValues = computed(
    () => new Set(props.options.rubbers.map((o) => o.value)),
);

/** 有值但不是預設選項的，就是自訂；按了「自訂」還沒打字時也要顯示輸入框 */
const customOpen = ref<Record<RubberSide, boolean>>({
    forehand: isCustom(style.value.forehand),
    backhand: isCustom(style.value.backhand),
});

function isCustom(value: string): boolean {
    return (
        value !== '' && !props.options.rubbers.some((o) => o.value === value)
    );
}

function pick(field: 'hand' | 'grip', value: string) {
    style.value[field] = style.value[field] === value ? '' : value;
}

const singleRows = computed(() => [
    { field: 'hand' as const, label: '持拍手', options: props.options.hands },
    { field: 'grip' as const, label: '持拍方式', options: props.options.grips },
]);

function pickRubber(side: RubberSide, value: string) {
    customOpen.value[side] = false;
    style.value[side] = style.value[side] === value ? '' : value;
}

function toggleCustom(side: RubberSide) {
    const open = !customOpen.value[side];
    customOpen.value[side] = open;
    if (!open || presetValues.value.has(style.value[side])) {
        style.value[side] = '';
    }
}

const chip = (active: boolean) =>
    active
        ? 'border-primary bg-primary text-primary-foreground'
        : 'hover:bg-accent';
</script>

<template>
    <div class="grid gap-3">
        <div
            v-for="row in singleRows"
            :key="row.field"
            class="flex flex-wrap items-center gap-1.5"
        >
            <span class="w-16 shrink-0 text-xs text-muted-foreground">{{
                row.label
            }}</span>
            <button
                v-for="option in row.options"
                :key="option.value"
                type="button"
                class="rounded-full border px-2.5 py-0.5 text-sm transition-colors"
                :class="chip(style[row.field] === option.value)"
                :aria-pressed="style[row.field] === option.value"
                @click="pick(row.field, option.value)"
            >
                {{ option.label }}
            </button>
        </div>
        <div
            v-for="side in SIDES"
            :key="side.key"
            class="flex flex-wrap items-center gap-1.5"
        >
            <span class="w-16 shrink-0 text-xs text-muted-foreground">{{
                side.label
            }}</span>
            <button
                v-for="option in options.rubbers"
                :key="option.value"
                type="button"
                class="rounded-full border px-2.5 py-0.5 text-sm transition-colors"
                :class="
                    chip(
                        !customOpen[side.key] &&
                            style[side.key] === option.value,
                    )
                "
                :aria-pressed="
                    !customOpen[side.key] && style[side.key] === option.value
                "
                @click="pickRubber(side.key, option.value)"
            >
                {{ option.label }}
            </button>
            <button
                type="button"
                class="rounded-full border px-2.5 py-0.5 text-sm transition-colors"
                :class="chip(customOpen[side.key])"
                :aria-pressed="customOpen[side.key]"
                @click="toggleCustom(side.key)"
            >
                自訂
            </button>
            <input
                v-if="customOpen[side.key]"
                v-model="style[side.key]"
                type="text"
                maxlength="30"
                :aria-label="`${side.label}（自訂）`"
                placeholder="例如：表膠、防弧圈"
                class="h-7 w-40 rounded-md border bg-background px-2 text-sm"
            />
        </div>
    </div>
</template>

<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

/** 參賽選手名單：一次新增一位，按 Enter 或「新增」加入，點 × 移除 */
const props = defineProps<{ id?: string; max: number }>();
const roster = defineModel<string[]>({ required: true });

const MAX_LENGTH = 50;
const draft = ref('');
const full = computed(() => roster.value.length >= props.max);

function add() {
    const name = draft.value.trim().slice(0, MAX_LENGTH);
    if (name !== '' && !roster.value.includes(name) && !full.value) {
        roster.value = [...roster.value, name];
    }
    draft.value = '';
}

function remove(name: string) {
    roster.value = roster.value.filter((n) => n !== name);
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Enter' && !event.isComposing) {
        event.preventDefault();
        add();
    }
}
</script>

<template>
    <div class="grid gap-2">
        <div v-if="roster.length" class="flex flex-wrap gap-1.5">
            <span
                v-for="name in roster"
                :key="name"
                class="inline-flex items-center gap-1 rounded-full bg-secondary px-2.5 py-0.5 text-sm"
            >
                {{ name }}
                <button
                    type="button"
                    class="text-muted-foreground hover:text-destructive"
                    :aria-label="`移除選手 ${name}`"
                    @click="remove(name)"
                >
                    <X class="size-3.5" />
                </button>
            </span>
        </div>
        <div v-if="!full" class="flex gap-2 sm:max-w-sm">
            <Input
                :id="id"
                v-model="draft"
                :maxlength="MAX_LENGTH"
                placeholder="選手姓名"
                aria-label="新增選手"
                @keydown="onKeydown"
            />
            <Button type="button" variant="outline" @click="add">
                <Plus /> 新增
            </Button>
        </div>
        <p v-else class="text-xs text-muted-foreground">
            名單最多 {{ max }} 位。
        </p>
    </div>
</template>

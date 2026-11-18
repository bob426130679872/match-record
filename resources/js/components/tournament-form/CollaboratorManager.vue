<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { UserPlus, X } from '@lucide/vue';
import { computed } from 'vue';
import TournamentCollaboratorController from '@/actions/App/Http/Controllers/TournamentCollaboratorController';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/composables/useInitials';
import type { PlayerSummary } from '@/types';

/**
 * 共同編輯者：輸入對方的帳號代稱就直接加入。共編者能做的事跟建立者一樣
 * （只差不能刪除賽事），但這場賽事仍只算建立者的戰績。
 */
const props = defineProps<{
    tournamentId: number;
    owner: PlayerSummary;
    collaborators: PlayerSummary[];
}>();

const { getInitials } = useInitials();
const me = computed(() => usePage().props.auth.user.username);

const form = useForm({ username: '' });

function add() {
    form.post(TournamentCollaboratorController.store.url(props.tournamentId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function remove(person: PlayerSummary) {
    const leaving = person.username === me.value;
    const message = leaving
        ? '確定退出這場賽事的共同編輯？退出後就不能再編輯了。'
        : `確定移除 ${person.name}（@${person.username}）的編輯權限？`;
    if (!confirm(message)) {
        return;
    }
    router.delete(
        TournamentCollaboratorController.destroy.url({
            tournament: props.tournamentId,
            user: person.username,
        }),
        { preserveScroll: true },
    );
}

const people = computed(() => [
    { ...props.owner, role: '建立者' as const },
    ...props.collaborators.map((c) => ({ ...c, role: '共同編輯' as const })),
]);
</script>

<template>
    <section class="space-y-3">
        <div>
            <h2 class="text-lg font-semibold">共同編輯</h2>
            <p class="text-sm text-muted-foreground">
                輸入對方的帳號代稱，對方就能一起編輯這場賽事和相簿（除了刪除賽事）。賽事仍只出現在
                {{ owner.name }} 的戰績牆、只算 {{ owner.name }} 的戰績。
            </p>
        </div>

        <ul class="divide-y rounded-lg border">
            <li
                v-for="person in people"
                :key="person.username"
                class="flex items-center gap-3 px-3 py-2"
            >
                <Avatar class="size-8">
                    <AvatarImage
                        v-if="person.avatar"
                        :src="person.avatar"
                        :alt="person.name"
                    />
                    <AvatarFallback>{{
                        getInitials(person.name)
                    }}</AvatarFallback>
                </Avatar>
                <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-medium">
                        {{ person.name }}
                        <span
                            v-if="person.username === me"
                            class="text-muted-foreground"
                            >（你）</span
                        >
                    </div>
                    <div class="text-xs text-muted-foreground">
                        @{{ person.username }} · {{ person.role }}
                    </div>
                </div>
                <Button
                    v-if="person.role === '共同編輯'"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground hover:text-destructive"
                    @click="remove(person)"
                >
                    <X /> {{ person.username === me ? '退出' : '移除' }}
                </Button>
            </li>
        </ul>

        <form class="flex gap-2" @submit.prevent="add">
            <div
                class="flex flex-1 items-center rounded-md border focus-within:ring-[3px] focus-within:ring-ring/50"
            >
                <span class="pl-3 text-muted-foreground">@</span>
                <Input
                    v-model="form.username"
                    aria-label="對方的帳號代稱"
                    placeholder="對方的帳號代稱"
                    autocapitalize="none"
                    spellcheck="false"
                    class="border-0 pl-1 shadow-none focus-visible:ring-0"
                />
            </div>
            <Button
                type="submit"
                variant="outline"
                :disabled="form.processing || !form.username.trim()"
            >
                <UserPlus /> 加入
            </Button>
        </form>
        <InputError :message="form.errors.username" />
    </section>
</template>

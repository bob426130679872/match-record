<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import PhotoManager from '@/components/tournament-form/PhotoManager.vue';
import TournamentForm from '@/components/tournament-form/TournamentForm.vue';
import {
    formFromTournament,
    toPayload,
} from '@/components/tournament-form/types';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { dashboard } from '@/routes';
import { destroy, show, update } from '@/routes/tournaments';
import type { FormOptions, TournamentDetail } from '@/types';

const props = defineProps<FormOptions & { tournament: TournamentDetail }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: '管理後台', href: dashboard() },
            { title: '編輯賽事', href: '#' },
        ],
    },
});

const page = usePage();
const username = computed(() => page.props.auth.user.username);

const form = useForm(formFromTournament(props.tournament));

function submit() {
    form.transform(toPayload).put(update.url(props.tournament.id), {
        preserveScroll: true,
        // 存檔後用伺服器整理過的資料重建表單（排序、自動加總的點數）
        onSuccess: () =>
            form.defaults(formFromTournament(props.tournament)).reset(),
    });
}

function remove() {
    if (
        confirm(
            `確定刪除「${props.tournament.title}」？對戰紀錄與相簿都會一起刪除，無法復原。`,
        )
    ) {
        router.delete(destroy.url(props.tournament.id));
    }
}
</script>

<template>
    <Head :title="`編輯：${tournament.title}`" />

    <div class="mx-auto w-full max-w-3xl space-y-8 px-4 py-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold">編輯賽事</h1>
            <Button variant="outline" size="sm" as-child>
                <Link
                    :href="show({ user: username, tournament: tournament.id })"
                    ><ExternalLink /> 查看公開頁</Link
                >
            </Button>
        </div>

        <PhotoManager
            :tournament-id="tournament.id"
            :photos="tournament.photos"
            :cover-photo-id="tournament.cover_photo_id"
        />

        <Separator />

        <TournamentForm
            :form="form"
            :categories="categories"
            :formats="formats"
            :play-styles="playStyles"
            submit-label="儲存變更"
            @submit="submit"
        >
            <template #actions>
                <Button
                    type="button"
                    variant="ghost"
                    class="ml-auto text-destructive hover:text-destructive"
                    @click="remove"
                    >刪除賽事</Button
                >
            </template>
        </TournamentForm>
    </div>
</template>

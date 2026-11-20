<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import TournamentForm from '@/components/tournament-form/TournamentForm.vue';
import {
    formFromTournament,
    pruneBlankRubbers,
    toPayload,
} from '@/components/tournament-form/types';
import { dashboard } from '@/routes';
import { create, store } from '@/routes/tournaments';
import type { FormOptions } from '@/types';

defineProps<FormOptions>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: '管理後台', href: dashboard() },
            { title: '新增賽事', href: create() },
        ],
    },
});

const form = useForm(formFromTournament());

function submit() {
    pruneBlankRubbers(form);
    form.transform(toPayload).post(store.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="新增賽事" />

    <div class="mx-auto w-full max-w-3xl px-4 py-6">
        <h1 class="mb-6 text-2xl font-bold">新增賽事</h1>
        <TournamentForm
            :form="form"
            :categories="categories"
            :formats="formats"
            :play-styles="playStyles"
            submit-label="建立賽事"
            @submit="submit"
        >
            <template #actions>
                <span class="text-sm text-muted-foreground"
                    >建立後就能上傳相簿。</span
                >
            </template>
        </TournamentForm>
    </div>
</template>

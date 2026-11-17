<script setup lang="ts">
import { Form, Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AvatarController from '@/actions/App/Http/Controllers/Settings/AvatarController';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: '個人檔案',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();

const avatarInput = ref<HTMLInputElement | null>(null);
const avatarError = ref<string | undefined>();
const avatarUploading = ref(false);

function uploadAvatar(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';
    if (!file) {
        return;
    }

    avatarError.value = undefined;
    router.post(
        AvatarController.store.url(),
        { avatar: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => (avatarUploading.value = true),
            onFinish: () => (avatarUploading.value = false),
            onError: (errors) => (avatarError.value = errors.avatar),
        },
    );
}

function removeAvatar() {
    router.delete(AvatarController.destroy.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="個人檔案" />

    <h1 class="sr-only">個人檔案</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="頭像"
            description="顯示在你的戰績牆上"
        />

        <div class="flex items-center gap-4">
            <Avatar class="size-16 text-lg">
                <AvatarImage
                    v-if="user.avatar"
                    :src="user.avatar"
                    :alt="user.name"
                />
                <AvatarFallback>{{ getInitials(user.name) }}</AvatarFallback>
            </Avatar>
            <div class="flex gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="avatarUploading"
                    @click="avatarInput?.click()"
                    >{{ avatarUploading ? '上傳中…' : '上傳頭像' }}</Button
                >
                <Button
                    v-if="user.avatar"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="removeAvatar"
                    >移除</Button
                >
            </div>
            <input
                ref="avatarInput"
                type="file"
                accept="image/*"
                class="hidden"
                @change="uploadAvatar"
            />
        </div>
        <InputError :message="avatarError" />
    </div>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="個人檔案"
            description="帳號代稱、顯示名稱、球風與器材"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="username">帳號代稱</Label>
                <div
                    class="flex items-center rounded-md border focus-within:ring-[3px] focus-within:ring-ring/50"
                >
                    <span class="pl-3 text-muted-foreground">@</span>
                    <Input
                        id="username"
                        name="username"
                        :default-value="user.username"
                        required
                        autocapitalize="none"
                        spellcheck="false"
                        class="border-0 pl-1 shadow-none focus-visible:ring-0"
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    改了之後，舊的戰績牆網址就會失效。
                </p>
                <InputError :message="errors.username" />
            </div>

            <div class="grid gap-2">
                <Label for="name">顯示名稱</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="email"
                />
                <InputError :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    你的 Email 還沒驗證。
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline underline-offset-4"
                    >
                        重新寄送驗證信
                    </Link>
                </p>
                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    驗證信已寄出。
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="bio">球風簡介（選填）</Label>
                <Input
                    id="bio"
                    name="bio"
                    :default-value="user.bio ?? ''"
                    maxlength="200"
                    placeholder="例如：右手橫拍兩面反膠／球齡 3 年"
                />
                <InputError :message="errors.bio" />
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid gap-2">
                    <Label for="blade">底板（選填）</Label>
                    <Input
                        id="blade"
                        name="blade"
                        :default-value="user.blade ?? ''"
                    />
                    <InputError :message="errors.blade" />
                </div>
                <div class="grid gap-2">
                    <Label for="forehand_rubber">正手膠皮（選填）</Label>
                    <Input
                        id="forehand_rubber"
                        name="forehand_rubber"
                        :default-value="user.forehand_rubber ?? ''"
                    />
                    <InputError :message="errors.forehand_rubber" />
                </div>
                <div class="grid gap-2">
                    <Label for="backhand_rubber">反手膠皮（選填）</Label>
                    <Input
                        id="backhand_rubber"
                        name="backhand_rubber"
                        :default-value="user.backhand_rubber ?? ''"
                    />
                    <InputError :message="errors.backhand_rubber" />
                </div>
            </div>

            <Button :disabled="processing" data-test="update-profile-button"
                >儲存</Button
            >
        </Form>
    </div>

    <DeleteUser />
</template>

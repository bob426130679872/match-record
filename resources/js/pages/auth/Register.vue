<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: '建立帳號',
        description: '建立你的桌球戰績牆',
    },
});
</script>

<template>
    <Head title="註冊" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="username">帳號代稱</Label>
                <div
                    class="flex items-center rounded-md border focus-within:ring-[3px] focus-within:ring-ring/50"
                >
                    <span class="pl-3 text-muted-foreground">@</span>
                    <Input
                        id="username"
                        type="text"
                        required
                        v-focus
                        :tabindex="1"
                        autocomplete="username"
                        autocapitalize="none"
                        spellcheck="false"
                        name="username"
                        placeholder="your_name"
                        class="border-0 pl-1 shadow-none focus-visible:ring-0"
                    />
                </div>
                <p class="text-xs text-muted-foreground">
                    英文、數字、底線，3～30 字。你的戰績牆網址會是 /@代稱。
                </p>
                <InputError :message="errors.username" />
            </div>

            <div class="grid gap-2">
                <Label for="name">顯示名稱</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    :tabindex="1"
                    autocomplete="name"
                    name="name"
                    placeholder="例如：王小明"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="2"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">密碼</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    name="password"
                    placeholder="密碼"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">確認密碼</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="4"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="再輸入一次密碼"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                建立帳號
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            已經有帳號了？
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="6"
                >登入</TextLink
            >
        </div>
    </Form>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard, home, login, register } from '@/routes';
import { show as playerShow } from '@/routes/players';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background">
        <header
            class="sticky top-0 z-10 border-b bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-14 max-w-5xl items-center justify-between px-4"
            >
                <Link :href="home()" class="flex items-center">
                    <AppLogo />
                </Link>
                <nav class="flex items-center gap-2">
                    <template v-if="user">
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="playerShow(user.username)"
                                >我的戰績牆</Link
                            >
                        </Button>
                        <Button size="sm" as-child>
                            <Link :href="dashboard()">管理後台</Link>
                        </Button>
                    </template>
                    <template v-else>
                        <Button variant="ghost" size="sm" as-child>
                            <Link :href="login()">登入</Link>
                        </Button>
                        <Button size="sm" as-child>
                            <Link :href="register()">免費註冊</Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>
        <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6 sm:py-8">
            <slot />
        </main>
        <footer class="border-t py-6 text-center text-sm text-muted-foreground">
            {{ page.props.name }} · 桌球個人戰績牆
        </footer>
        <Toaster />
    </div>
</template>

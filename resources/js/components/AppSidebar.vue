<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, LayoutGrid, Plus } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { show as playerShow } from '@/routes/players';
import { create } from '@/routes/tournaments';
import type { NavItem } from '@/types';

const user = computed(() => usePage().props.auth.user);

const mainNavItems = computed<NavItem[]>(() => [
    { title: '我的賽事', href: dashboard(), icon: LayoutGrid },
    { title: '新增賽事', href: create(), icon: Plus },
    {
        title: '我的戰績牆',
        href: playerShow(user.value.username),
        icon: ExternalLink,
    },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

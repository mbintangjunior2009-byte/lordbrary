<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { BookCopy, BookOpen, BookMarked, BarChart3, Folder, LayoutGrid, LibraryBig, Tags, Users } from 'lucide-vue-next';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

type SidebarNavItem = NavItem & { url: string };

const page = usePage<SharedData>();

const mainNavItems = computed<SidebarNavItem[]>(() => {
    const items: SidebarNavItem[] = [
        {
            title: 'Dashboard',
            href: '/dashboard',
            url: '/dashboard',
            icon: LayoutGrid,
        },
    ];

    if (page.props.auth.user?.role === 'admin') {
        items.push(
            {
                title: 'Kelola User',
                href: '/users',
                url: '/users',
                icon: Users,
            },
            {
                title: 'Kelola Kategori',
                href: '/categories',
                url: '/categories',
                icon: Tags,
            },
            {
                title: 'Kelola Buku',
                href: '/books',
                url: '/books',
                icon: LibraryBig,
            },
        );
    }

    items.push({
        title: 'Kelola Anggota',
        href: '/members',
        url: '/members',
        icon: BookMarked,
    });

    items.push({
        title: 'Kelola Peminjaman',
        href: '/loans',
        url: '/loans',
        icon: BookCopy,
    });

    items.push({
        title: 'Rekap Bulanan',
        href: '/rekap',
        url: '/rekap',
        icon: BarChart3,
    });

    return items;
});

const footerNavItems: NavItem[] = [
    {
        title: 'Github Repo',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: Folder,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type BreadcrumbItem, type Paginator, type SharedData, type User } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    users: Paginator<User>;
    filters: { search: string };
}

const props = defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola User', href: '/users' },
];

const search = ref(props.filters.search);

function applySearch() {
    router.get(route('users.index'), { search: search.value }, { preserveState: true });
}

function remove(user: User) {
    if (confirm(`Hapus user "${user.name}"?`)) {
        router.delete(route('users.destroy', user.id));
    }
}

const prevLink = props.users.links[0];
const nextLink = props.users.links[props.users.links.length - 1];
</script>

<template>
    <Head title="Kelola User" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div v-if="page.props.flash?.success" class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
                {{ page.props.flash.success }}
            </div>

            <div v-if="page.props.flash?.error" class="rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">
                {{ page.props.flash.error }}
            </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <form class="flex w-full max-w-sm items-center gap-2" @submit.prevent="applySearch">
                    <Input v-model="search" type="search" placeholder="Cari nama atau email..." />
                    <Button type="submit" variant="outline" size="icon" aria-label="Cari">
                        <Search />
                    </Button>
                </form>
                <Button as-child>
                    <Link :href="route('users.create')">
                        <Plus />
                        Tambah User
                    </Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Email</th>
                            <th class="px-4 py-2 font-medium">Role</th>
                            <th class="px-4 py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="user in users.data" :key="user.id" class="border-t">
                            <td class="px-4 py-2">{{ user.name }}</td>
                            <td class="px-4 py-2">{{ user.email }}</td>
                            <td class="px-4 py-2">{{ user.role }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Button as-child variant="outline" size="sm">
                                        <Link :href="route('users.edit', user.id)">Edit</Link>
                                    </Button>
                                    <Button variant="destructive" size="sm" @click="remove(user)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="users.data.length === 0">
                            <td colspan="4" class="px-4 py-8 text-center text-muted-foreground">Tidak ada user yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-sm text-muted-foreground">
                <span>
                    Menampilkan {{ users.from ?? 0 }}–{{ users.to ?? 0 }} dari {{ users.total }} user
                </span>
                <div class="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="prevLink?.url === null || prevLink === undefined"
                        @click="router.visit(String(prevLink?.url))"
                    >
                        Sebelumnya
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="nextLink?.url === null || nextLink === undefined"
                        @click="router.visit(String(nextLink?.url))"
                    >
                        Berikutnya
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

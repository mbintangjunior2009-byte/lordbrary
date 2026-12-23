<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type BreadcrumbItem, type Member, type Paginator, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    members: Paginator<Member>;
    filters: { search: string };
}

const props = defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Anggota', href: '/members' },
];

const search = ref(props.filters.search);

function applySearch() {
    router.get(route('members.index'), { search: search.value }, { preserveState: true });
}

function remove(member: Member) {
    if (confirm(`Hapus anggota "${member.name}"?`)) {
        router.delete(route('members.destroy', member.id));
    }
}

const prevLink = props.members.links[0];
const nextLink = props.members.links[props.members.links.length - 1];
</script>

<template>
    <Head title="Kelola Anggota" />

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
                    <Input v-model="search" type="search" placeholder="Cari kode, nama, atau email..." />
                    <Button type="submit" variant="outline" size="icon" aria-label="Cari">
                        <Search />
                    </Button>
                </form>
                <Button as-child>
                    <Link :href="route('members.create')">
                        <Plus />
                        Tambah Anggota
                    </Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Kode</th>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Email</th>
                            <th class="px-4 py-2 font-medium">Telepon</th>
                            <th class="px-4 py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="member in members.data" :key="member.id" class="border-t">
                            <td class="px-4 py-2">{{ member.code }}</td>
                            <td class="px-4 py-2">{{ member.name }}</td>
                            <td class="px-4 py-2">{{ member.email ?? '-' }}</td>
                            <td class="px-4 py-2">{{ member.phone ?? '-' }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Button as-child variant="outline" size="sm">
                                        <Link :href="route('members.edit', member.id)">Edit</Link>
                                    </Button>
                                    <Button variant="destructive" size="sm" @click="remove(member)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="members.data.length === 0">
                            <td colspan="5" class="px-4 py-8 text-center text-muted-foreground">Tidak ada anggota yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ members.from ?? 0 }}–{{ members.to ?? 0 }} dari {{ members.total }} anggota</span>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" :disabled="!prevLink?.url" @click="router.visit(String(prevLink?.url))">Sebelumnya</Button>
                    <Button variant="outline" size="sm" :disabled="!nextLink?.url" @click="router.visit(String(nextLink?.url))">Berikutnya</Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

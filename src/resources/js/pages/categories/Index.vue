<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type BreadcrumbItem, type Category, type Paginator, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    categories: Paginator<Category>;
    filters: { search: string };
}

const props = defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Kategori', href: '/categories' },
];

const search = ref(props.filters.search);

function applySearch() {
    router.get(route('categories.index'), { search: search.value }, { preserveState: true });
}

function remove(category: Category) {
    if (confirm(`Hapus kategori "${category.name}"?`)) {
        router.delete(route('categories.destroy', category.id));
    }
}

const prevLink = props.categories.links[0];
const nextLink = props.categories.links[props.categories.links.length - 1];
</script>

<template>
    <Head title="Kelola Kategori" />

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
                    <Input v-model="search" type="search" placeholder="Cari nama kategori..." />
                    <Button type="submit" variant="outline" size="icon" aria-label="Cari">
                        <Search />
                    </Button>
                </form>
                <Button as-child>
                    <Link :href="route('categories.create')">
                        <Plus />
                        Tambah Kategori
                    </Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Nama</th>
                            <th class="px-4 py-2 font-medium">Jumlah Buku</th>
                            <th class="px-4 py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="category in categories.data" :key="category.id" class="border-t">
                            <td class="px-4 py-2">{{ category.name }}</td>
                            <td class="px-4 py-2">{{ category.books_count ?? 0 }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Button as-child variant="outline" size="sm">
                                        <Link :href="route('categories.edit', category.id)">Edit</Link>
                                    </Button>
                                    <Button variant="destructive" size="sm" @click="remove(category)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="categories.data.length === 0">
                            <td colspan="3" class="px-4 py-8 text-center text-muted-foreground">Tidak ada kategori yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ categories.from ?? 0 }}–{{ categories.to ?? 0 }} dari {{ categories.total }} kategori</span>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" :disabled="!prevLink?.url" @click="router.visit(String(prevLink?.url))">Sebelumnya</Button>
                    <Button variant="outline" size="sm" :disabled="!nextLink?.url" @click="router.visit(String(nextLink?.url))">Berikutnya</Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

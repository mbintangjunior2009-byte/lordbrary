<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type Book, type BreadcrumbItem, type Paginator, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    books: Paginator<Book>;
    filters: { search: string };
}

const props = defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Buku', href: '/books' },
];

const search = ref(props.filters.search);

function applySearch() {
    router.get(route('books.index'), { search: search.value }, { preserveState: true });
}

function remove(book: Book) {
    if (confirm(`Hapus buku "${book.title}"?`)) {
        router.delete(route('books.destroy', book.id));
    }
}

const prevLink = props.books.links[0];
const nextLink = props.books.links[props.books.links.length - 1];
</script>

<template>
    <Head title="Kelola Buku" />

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
                    <Input v-model="search" type="search" placeholder="Cari kode, judul, atau penulis..." />
                    <Button type="submit" variant="outline" size="icon" aria-label="Cari">
                        <Search />
                    </Button>
                </form>
                <Button as-child>
                    <Link :href="route('books.create')">
                        <Plus />
                        Tambah Buku
                    </Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Kode</th>
                            <th class="px-4 py-2 font-medium">Judul</th>
                            <th class="px-4 py-2 font-medium">Penulis</th>
                            <th class="px-4 py-2 font-medium">Kategori</th>
                            <th class="px-4 py-2 font-medium">Stok</th>
                            <th class="px-4 py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="book in books.data" :key="book.id" class="border-t">
                            <td class="px-4 py-2">{{ book.code }}</td>
                            <td class="px-4 py-2">{{ book.title }}</td>
                            <td class="px-4 py-2">{{ book.author }}</td>
                            <td class="px-4 py-2">{{ book.category?.name ?? '-' }}</td>
                            <td class="px-4 py-2">{{ book.stock }}</td>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <Button as-child variant="outline" size="sm">
                                        <Link :href="route('books.edit', book.id)">Edit</Link>
                                    </Button>
                                    <Button variant="destructive" size="sm" @click="remove(book)">Hapus</Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="books.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Tidak ada buku yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ books.from ?? 0 }}–{{ books.to ?? 0 }} dari {{ books.total }} buku</span>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" :disabled="!prevLink?.url" @click="router.visit(String(prevLink?.url))">Sebelumnya</Button>
                    <Button variant="outline" size="sm" :disabled="!nextLink?.url" @click="router.visit(String(nextLink?.url))">Berikutnya</Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

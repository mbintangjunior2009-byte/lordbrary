<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type Book, type BreadcrumbItem, type Category } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Props {
    book: Book;
    categories: Category[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Buku', href: '/books' },
    { title: 'Edit Buku', href: `/books/${props.book.id}/edit` },
];

const form = useForm({
    code: props.book.code,
    title: props.book.title,
    author: props.book.author,
    publisher: props.book.publisher ?? '',
    year: props.book.year === null ? '' : String(props.book.year),
    stock: props.book.stock,
    category_id: String(props.book.category_id),
});

function submit() {
    form.put(route('books.update', props.book.id));
}
</script>

<template>
    <Head title="Edit Buku" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <form class="max-w-xl space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="code">Kode</Label>
                    <Input id="code" v-model="form.code" type="text" required />
                    <InputError :message="form.errors.code" />
                </div>

                <div class="space-y-2">
                    <Label for="title">Judul</Label>
                    <Input id="title" v-model="form.title" type="text" required />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="space-y-2">
                    <Label for="author">Penulis</Label>
                    <Input id="author" v-model="form.author" type="text" required />
                    <InputError :message="form.errors.author" />
                </div>

                <div class="space-y-2">
                    <Label for="category_id">Kategori</Label>
                    <select
                        id="category_id"
                        v-model="form.category_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                        required
                    >
                        <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
                    </select>
                    <InputError :message="form.errors.category_id" />
                </div>

                <div class="space-y-2">
                    <Label for="publisher">Penerbit (opsional)</Label>
                    <Input id="publisher" v-model="form.publisher" type="text" />
                    <InputError :message="form.errors.publisher" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <Label for="year">Tahun (opsional)</Label>
                        <Input id="year" v-model="form.year" type="number" min="1900" max="2100" />
                        <InputError :message="form.errors.year" />
                    </div>
                    <div class="space-y-2">
                        <Label for="stock">Stok</Label>
                        <Input id="stock" v-model="form.stock" type="number" min="0" required />
                        <InputError :message="form.errors.stock" />
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                    <Button as-child variant="outline">
                        <Link :href="route('books.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

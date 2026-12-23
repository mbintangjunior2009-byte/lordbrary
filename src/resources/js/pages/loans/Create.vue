<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { type Book, type BreadcrumbItem, type Member } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Props {
    members: Member[];
    books: Book[];
    loanDays: number;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Peminjaman', href: '/loans' },
    { title: 'Pinjam Buku', href: '/loans/create' },
];

const form = useForm({
    member_id: '',
    book_id: '',
});

function submit() {
    form.post(route('loans.store'));
}
</script>

<template>
    <Head title="Pinjam Buku" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <p class="max-w-xl text-sm text-muted-foreground">
                Lama pinjam {{ loanDays }} hari. Jika buku dikembalikan melewati jatuh tempo, denda dihitung server Rp1.000 per hari keterlambatan.
            </p>

            <form class="max-w-xl space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="member_id">Anggota</Label>
                    <select
                        id="member_id"
                        v-model="form.member_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                        required
                    >
                        <option value="" disabled>Pilih anggota</option>
                        <option v-for="member in members" :key="member.id" :value="member.id">
                            {{ member.name }} ({{ member.code }})
                        </option>
                    </select>
                    <InputError :message="form.errors.member_id" />
                </div>

                <div class="space-y-2">
                    <Label for="book_id">Buku</Label>
                    <select
                        id="book_id"
                        v-model="form.book_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                        required
                    >
                        <option value="" disabled>Pilih buku</option>
                        <option v-for="book in books" :key="book.id" :value="book.id" :disabled="book.stock <= 0">
                            {{ book.title }} ({{ book.code }}) — stok {{ book.stock }}
                        </option>
                    </select>
                    <InputError :message="form.errors.book_id" />
                </div>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">Simpan Peminjaman</Button>
                    <Button as-child variant="outline">
                        <Link :href="route('loans.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

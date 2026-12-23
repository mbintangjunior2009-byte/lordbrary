<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { type BreadcrumbItem, type Loan, type Paginator, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import { ref } from 'vue';

interface Props {
    loans: Paginator<Loan>;
    filters: { search: string; status: string };
}

const props = defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Peminjaman', href: '/loans' },
];

const search = ref(props.filters.search);
const status = ref(props.filters.status);

function applyFilters() {
    router.get(route('loans.index'), { search: search.value, status: status.value }, { preserveState: true });
}

function returnLoan(loan: Loan) {
    if (confirm(`Kembalikan buku "${loan.book?.title ?? '-'}" dari ${loan.member?.name ?? '-'}?`)) {
        router.patch(route('loans.return', loan.id));
    }
}

function formatDate(value: string | null): string {
    if (value === null) {
        return '-';
    }

    return new Date(value).toLocaleDateString('id-ID');
}

const prevLink = props.loans.links[0];
const nextLink = props.loans.links[props.loans.links.length - 1];
</script>

<template>
    <Head title="Kelola Peminjaman" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <div v-if="page.props.flash?.success" class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
                {{ page.props.flash.success }}
            </div>

            <div v-if="page.props.flash?.error" class="rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">
                {{ page.props.flash.error }}
            </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <form class="flex flex-col gap-2 md:flex-row md:items-center" @submit.prevent="applyFilters">
                    <Input v-model="search" type="search" placeholder="Cari nama/kode anggota atau judul/kode buku..." />
                    <select
                        v-model="status"
                        class="flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                        aria-label="Status"
                    >
                        <option value="">Semua status</option>
                        <option value="dipinjam">dipinjam</option>
                        <option value="dikembalikan">dikembalikan</option>
                    </select>
                    <Button type="submit" variant="outline" size="icon" aria-label="Cari">
                        <Search />
                    </Button>
                </form>
                <Button as-child>
                    <Link :href="route('loans.create')">
                        <Plus />
                        Pinjam Buku
                    </Link>
                </Button>
            </div>

            <div class="overflow-x-auto rounded-xl border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50 text-left">
                        <tr>
                            <th class="px-4 py-2 font-medium">Anggota</th>
                            <th class="px-4 py-2 font-medium">Buku</th>
                            <th class="px-4 py-2 font-medium">Tgl Pinjam</th>
                            <th class="px-4 py-2 font-medium">Jatuh Tempo</th>
                            <th class="px-4 py-2 font-medium">Tgl Kembali</th>
                            <th class="px-4 py-2 font-medium">Status</th>
                            <th class="px-4 py-2 font-medium">Denda</th>
                            <th class="px-4 py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="loan in loans.data" :key="loan.id" class="border-t">
                            <td class="px-4 py-2">{{ loan.member?.name ?? '-' }} ({{ loan.member?.code ?? '-' }})</td>
                            <td class="px-4 py-2">{{ loan.book?.title ?? '-' }}</td>
                            <td class="px-4 py-2">{{ formatDate(loan.borrowed_at) }}</td>
                            <td class="px-4 py-2">{{ formatDate(loan.due_at) }}</td>
                            <td class="px-4 py-2">{{ formatDate(loan.returned_at) }}</td>
                            <td class="px-4 py-2">
                                <span
                                    class="rounded-full border px-2 py-0.5 text-xs"
                                    :class="loan.status === 'dipinjam' ? 'border-amber-400 bg-amber-50 text-amber-800' : 'border-emerald-400 bg-emerald-50 text-emerald-800'"
                                >
                                    {{ loan.status }}
                                </span>
                            </td>
                            <td class="px-4 py-2">Rp{{ loan.fine_amount.toLocaleString('id-ID') }}</td>
                            <td class="px-4 py-2">
                                <Button
                                    v-if="loan.status === 'dipinjam'"
                                    variant="outline"
                                    size="sm"
                                    @click="returnLoan(loan)"
                                >
                                    Kembalikan
                                </Button>
                                <span v-else class="text-xs text-muted-foreground">selesai</span>
                            </td>
                        </tr>
                        <tr v-if="loans.data.length === 0">
                            <td colspan="8" class="px-4 py-8 text-center text-muted-foreground">Tidak ada peminjaman yang cocok.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="flex items-center justify-between text-sm text-muted-foreground">
                <span>Menampilkan {{ loans.from ?? 0 }}–{{ loans.to ?? 0 }} dari {{ loans.total }} peminjaman</span>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="sm" :disabled="!prevLink?.url" @click="router.visit(String(prevLink?.url))">Sebelumnya</Button>
                    <Button variant="outline" size="sm" :disabled="!nextLink?.url" @click="router.visit(String(nextLink?.url))">Berikutnya</Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

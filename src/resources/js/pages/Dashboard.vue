<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem, type Loan, type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { BookOpen, LibraryBig, UsersRound } from 'lucide-vue-next';

interface Stats {
    totalBooks: number;
    totalMembers: number;
    activeLoans: number;
}

interface Props {
    stats: Stats;
    recentLoans: Loan[];
}

defineProps<Props>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
];

function formatDate(value: string | null): string {
    if (!value) return '-';
    return new Date(value).toLocaleDateString('id-ID');
}

function formatRupiah(value: number): string {
    return 'Rp' + value.toLocaleString('id-ID');
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
            <!-- Flash messages -->
            <div v-if="page.props.flash?.success" class="rounded-md border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">
                {{ page.props.flash.success }}
            </div>
            <div v-if="page.props.flash?.error" class="rounded-md border border-red-300 bg-red-50 px-4 py-2 text-sm text-red-800">
                {{ page.props.flash.error }}
            </div>

            <!-- 3 stat cards -->
            <div class="grid gap-4 md:grid-cols-3">
                <!-- Total Buku -->
                <div class="flex items-center gap-4 rounded-xl border p-5 shadow-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-violet-100">
                        <LibraryBig class="h-6 w-6 text-violet-700" />
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground">Total Buku</p>
                        <p class="text-2xl font-bold">{{ stats.totalBooks }}</p>
                    </div>
                </div>

                <!-- Total Anggota -->
                <div class="flex items-center gap-4 rounded-xl border p-5 shadow-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-violet-100">
                        <UsersRound class="h-6 w-6 text-violet-700" />
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground">Total Anggota</p>
                        <p class="text-2xl font-bold">{{ stats.totalMembers }}</p>
                    </div>
                </div>

                <!-- Pinjaman Aktif -->
                <div class="flex items-center gap-4 rounded-xl border p-5 shadow-sm">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-100">
                        <BookOpen class="h-6 w-6 text-amber-700" />
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground">Pinjaman Aktif</p>
                        <p class="text-2xl font-bold">{{ stats.activeLoans }}</p>
                    </div>
                </div>
            </div>

            <!-- 5 peminjaman terbaru -->
            <div class="rounded-xl border">
                <div class="border-b px-4 py-3">
                    <h2 class="font-semibold">Peminjaman Terbaru</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-muted/50 text-left">
                            <tr>
                                <th class="px-4 py-2 font-medium">Anggota</th>
                                <th class="px-4 py-2 font-medium">Buku</th>
                                <th class="px-4 py-2 font-medium">Tgl Pinjam</th>
                                <th class="px-4 py-2 font-medium">Jatuh Tempo</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                                <th class="px-4 py-2 font-medium">Denda</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="loan in recentLoans" :key="loan.id" class="border-t">
                                <td class="px-4 py-2">{{ loan.member?.name ?? '-' }}</td>
                                <td class="px-4 py-2">{{ loan.book?.title ?? '-' }}</td>
                                <td class="px-4 py-2">{{ formatDate(loan.borrowed_at) }}</td>
                                <td class="px-4 py-2">{{ formatDate(loan.due_at) }}</td>
                                <td class="px-4 py-2">
                                    <span
                                        class="rounded-full border px-2 py-0.5 text-xs"
                                        :class="loan.status === 'dipinjam' ? 'border-amber-400 bg-amber-50 text-amber-800' : 'border-emerald-400 bg-emerald-50 text-emerald-800'"
                                    >
                                        {{ loan.status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2">{{ formatRupiah(loan.fine_amount) }}</td>
                            </tr>
                            <tr v-if="recentLoans.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Belum ada data peminjaman.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

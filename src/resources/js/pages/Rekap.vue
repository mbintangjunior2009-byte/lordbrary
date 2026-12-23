<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { type BreadcrumbItem, type RekapFineRow, type RekapLoanRow } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Summary {
    totalLoans: number;
    totalFines: number;
}

interface Props {
    filters: { year: number; month: number };
    loansByDay: RekapLoanRow[];
    finesByDay: RekapFineRow[];
    summary: Summary;
    years: number[];
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Rekap Bulanan', href: '/rekap' },
];

const months = [
    { value: 1, label: 'Januari' },
    { value: 2, label: 'Februari' },
    { value: 3, label: 'Maret' },
    { value: 4, label: 'April' },
    { value: 5, label: 'Mei' },
    { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' },
    { value: 8, label: 'Agustus' },
    { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' },
    { value: 11, label: 'November' },
    { value: 12, label: 'Desember' },
];

const selectedYear = ref(props.filters.year);
const selectedMonth = ref(props.filters.month);

function applyFilter() {
    router.get(route('rekap'), { year: selectedYear.value, month: selectedMonth.value }, { preserveState: true });
}

function formatRupiah(value: number): string {
    return 'Rp' + Number(value).toLocaleString('id-ID');
}

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}

const selectedMonthLabel = months.find((m) => m.value === props.filters.month)?.label ?? '';
</script>

<template>
    <Head title="Rekap Bulanan" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">

            <!-- Filter bar -->
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="applyFilter">
                <div class="space-y-1">
                    <label class="text-sm font-medium" for="month-select">Bulan</label>
                    <select
                        id="month-select"
                        v-model="selectedMonth"
                        class="flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                    >
                        <option v-for="m in months" :key="m.value" :value="m.value">{{ m.label }}</option>
                    </select>
                </div>
                <div class="space-y-1">
                    <label class="text-sm font-medium" for="year-select">Tahun</label>
                    <select
                        id="year-select"
                        v-model="selectedYear"
                        class="flex h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                    >
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>
                <Button type="submit">Tampilkan</Button>
            </form>

            <!-- Summary cards -->
            <div class="grid gap-4 md:grid-cols-2">
                <div class="rounded-xl border p-5 shadow-sm">
                    <p class="text-sm text-muted-foreground">Total Peminjaman — {{ selectedMonthLabel }} {{ filters.year }}</p>
                    <p class="mt-1 text-3xl font-bold">{{ summary.totalLoans }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">berdasarkan tanggal pinjam</p>
                </div>
                <div class="rounded-xl border p-5 shadow-sm">
                    <p class="text-sm text-muted-foreground">Total Denda — {{ selectedMonthLabel }} {{ filters.year }}</p>
                    <p class="mt-1 text-3xl font-bold">{{ formatRupiah(summary.totalFines) }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">berdasarkan tanggal kembali</p>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <!-- Peminjaman per hari -->
                <div class="rounded-xl border">
                    <div class="border-b px-4 py-3">
                        <h2 class="font-semibold">Peminjaman per Hari</h2>
                        <p class="text-xs text-muted-foreground">Dihitung dari tanggal pinjam</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Tanggal</th>
                                    <th class="px-4 py-2 font-medium text-right">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in loansByDay" :key="row.date" class="border-t">
                                    <td class="px-4 py-2">{{ formatDate(row.date) }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ row.total_loans }}</td>
                                </tr>
                                <tr v-if="loansByDay.length === 0">
                                    <td colspan="2" class="px-4 py-8 text-center text-muted-foreground">Tidak ada data peminjaman.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Denda per hari -->
                <div class="rounded-xl border">
                    <div class="border-b px-4 py-3">
                        <h2 class="font-semibold">Denda per Hari</h2>
                        <p class="text-xs text-muted-foreground">Dihitung dari tanggal kembali</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50 text-left">
                                <tr>
                                    <th class="px-4 py-2 font-medium">Tanggal</th>
                                    <th class="px-4 py-2 font-medium text-right">Denda</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in finesByDay" :key="row.date" class="border-t">
                                    <td class="px-4 py-2">{{ formatDate(row.date) }}</td>
                                    <td class="px-4 py-2 text-right font-medium">{{ formatRupiah(row.total_fines) }}</td>
                                </tr>
                                <tr v-if="finesByDay.length === 0">
                                    <td colspan="2" class="px-4 py-8 text-center text-muted-foreground">Tidak ada denda pada periode ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>

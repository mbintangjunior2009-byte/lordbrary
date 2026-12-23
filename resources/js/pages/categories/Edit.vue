<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type BreadcrumbItem, type Category } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Props {
    category: Category;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Kategori', href: '/categories' },
    { title: 'Edit Kategori', href: `/categories/${props.category.id}/edit` },
];

const form = useForm({ name: props.category.name });

function submit() {
    form.put(route('categories.update', props.category.id));
}
</script>

<template>
    <Head title="Edit Kategori" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <form class="max-w-xl space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="name">Nama Kategori</Label>
                    <Input id="name" v-model="form.name" type="text" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                    <Button as-child variant="outline">
                        <Link :href="route('categories.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type BreadcrumbItem, type Member } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Props {
    member: Member;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola Anggota', href: '/members' },
    { title: 'Edit Anggota', href: `/members/${props.member.id}/edit` },
];

const form = useForm({
    code: props.member.code,
    name: props.member.name,
    email: props.member.email ?? '',
    phone: props.member.phone ?? '',
    address: props.member.address ?? '',
});

function submit() {
    form.put(route('members.update', props.member.id));
}
</script>

<template>
    <Head title="Edit Anggota" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <form class="max-w-xl space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="code">Kode Anggota</Label>
                    <Input id="code" v-model="form.code" type="text" required />
                    <InputError :message="form.errors.code" />
                </div>

                <div class="space-y-2">
                    <Label for="name">Nama</Label>
                    <Input id="name" v-model="form.name" type="text" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-2">
                    <Label for="email">Email (opsional)</Label>
                    <Input id="email" v-model="form.email" type="email" />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="space-y-2">
                    <Label for="phone">Telepon (opsional)</Label>
                    <Input id="phone" v-model="form.phone" type="text" />
                    <InputError :message="form.errors.phone" />
                </div>

                <div class="space-y-2">
                    <Label for="address">Alamat (opsional)</Label>
                    <Input id="address" v-model="form.address" type="text" />
                    <InputError :message="form.errors.address" />
                </div>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                    <Button as-child variant="outline">
                        <Link :href="route('members.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

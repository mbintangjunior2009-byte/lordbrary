<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { type BreadcrumbItem, type User } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Props {
    user: User;
}

const props = defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Kelola User', href: '/users' },
    { title: 'Edit User', href: `/users/${props.user.id}/edit` },
];

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    password: '',
});

function submit() {
    form.put(route('users.update', props.user.id));
}
</script>

<template>
    <Head title="Edit User" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
            <form class="max-w-xl space-y-4" @submit.prevent="submit">
                <div class="space-y-2">
                    <Label for="name">Nama</Label>
                    <Input id="name" v-model="form.name" type="text" required />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="space-y-2">
                    <Label for="email">Email</Label>
                    <Input id="email" v-model="form.email" type="email" required />
                    <InputError :message="form.errors.email" />
                </div>

                <div class="space-y-2">
                    <Label for="role">Role</Label>
                    <select
                        id="role"
                        v-model="form.role"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-sm"
                        required
                    >
                        <option value="petugas">petugas</option>
                        <option value="admin">admin</option>
                    </select>
                    <InputError :message="form.errors.role" />
                </div>

                <div class="space-y-2">
                    <Label for="password">Password (opsional)</Label>
                    <Input id="password" v-model="form.password" type="password" />
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex items-center gap-2">
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                    <Button as-child variant="outline">
                        <Link :href="route('users.index')">Batal</Link>
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

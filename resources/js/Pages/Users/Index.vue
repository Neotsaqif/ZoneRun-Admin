<script setup>
import { reactive, ref, watch } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Modal from '../../Components/Modal.vue';
import Pagination from '../../Components/Pagination.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { area, num } from '../../format';

const props = defineProps({ users: Object, filters: Object });

// Mirrors the rules in UserController. The server still enforces them; these only hide actions it would refuse.
const me = usePage().props.auth?.id;
const canEdit = (u) => u.id === me || u.role !== 'admin';
const canBanOrDelete = (u) => u.id !== me && u.role !== 'admin';

const f = reactive({ search: props.filters.search ?? '', role: props.filters.role ?? '', status: props.filters.status ?? '' });
let timer;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get('/admin/users', { ...f }, { preserveState: true, replace: true }), 300);
});

const show = ref(false);
const editing = ref(null);
const form = useForm({ name: '', email: '', password: '', role: 'user', color: '#2C5A47' });

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    show.value = true;
}
function openEdit(u) {
    editing.value = u;
    form.clearErrors();
    form.name = u.name; form.email = u.email; form.password = ''; form.role = u.role; form.color = u.color;
    show.value = true;
}
function submit() {
    const opts = {
        preserveScroll: true,
        // A refused change comes back as a flash error, which Inertia still treats as success.
        // Keep the modal open in that case so the admin can see why.
        onSuccess: (page) => { if (!page.props.flash?.error) show.value = false; },
    };
    editing.value ? form.put(`/admin/users/${editing.value.id}`, opts) : form.post('/admin/users', opts);
}
const ban = (u) => router.patch(`/admin/users/${u.id}/ban`, {}, { preserveScroll: true });
const remove = (u) => confirm(`Delete ${u.name}? Their runs and territories are deleted too.`) && router.delete(`/admin/users/${u.id}`, { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Users">
        <template #actions>
            <button class="btn btn-primary" @click="openCreate"><i class="bi bi-plus-lg me-1"></i> Add user</button>
        </template>

        <div class="zr-card">
            <div class="zr-card-body d-flex flex-wrap gap-2">
                <input v-model="f.search" type="search" class="form-control" style="max-width:280px" placeholder="Search name or email" aria-label="Search users" />
                <select v-model="f.role" class="form-select" style="max-width:150px" aria-label="Role">
                    <option value="">All roles</option><option value="user">User</option><option value="admin">Admin</option>
                </select>
                <select v-model="f.status" class="form-select" style="max-width:150px" aria-label="Status">
                    <option value="">Any status</option><option value="active">Active</option><option value="banned">Banned</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="table zr-table align-middle">
                    <thead><tr><th>User</th><th>Role</th><th class="text-end">Runs</th><th class="text-end">Territory</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="u in users.data" :key="u.id">
                            <td>
                                <div class="d-flex align-items-center"><span class="zr-dot" :style="{ background: u.color }"></span>
                                    <div><div class="fw-semibold">{{ u.name }}</div><div class="small zr-muted">{{ u.email }}</div></div>
                                </div>
                            </td>
                            <td><StatusBadge :status="u.role" /></td>
                            <td class="text-end">{{ num(u.activities_count) }}</td>
                            <td class="text-end">{{ area(u.area) }}</td>
                            <td><StatusBadge :status="u.banned_at ? 'banned' : 'active'" /></td>
                            <td class="text-end text-nowrap">
                                <button v-if="canEdit(u)" class="btn btn-sm btn-outline-secondary me-1" @click="openEdit(u)">Edit</button>
                                <button v-if="canBanOrDelete(u)" class="btn btn-sm btn-outline-secondary me-1" @click="ban(u)">{{ u.banned_at ? 'Reinstate' : 'Ban' }}</button>
                                <button v-if="canBanOrDelete(u)" class="btn btn-sm btn-outline-danger" @click="remove(u)" aria-label="Delete user"><i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                        <tr v-if="!users.data.length"><td colspan="6" class="text-center zr-muted py-4">No users match these filters.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="users.links" />
        </div>

        <Modal :show="show" :title="editing ? 'Edit user' : 'Add user'" @close="show = false">
            <form id="user-form" @submit.prevent="submit">
                <div class="mb-3"><label class="form-label" for="u-name">Name</label>
                    <input id="u-name" v-model="form.name" class="form-control" :class="{ 'is-invalid': form.errors.name }" required />
                    <div class="invalid-feedback">{{ form.errors.name }}</div></div>
                <div class="mb-3"><label class="form-label" for="u-email">Email</label>
                    <input id="u-email" v-model="form.email" type="email" class="form-control" :class="{ 'is-invalid': form.errors.email }" required />
                    <div class="invalid-feedback">{{ form.errors.email }}</div></div>
                <div class="mb-3"><label class="form-label" for="u-pass">Password</label>
                    <input id="u-pass" v-model="form.password" type="password" class="form-control" :class="{ 'is-invalid': form.errors.password }" :required="!editing" autocomplete="new-password" />
                    <div class="form-text" v-if="editing">Leave blank to keep the current password.</div>
                    <div class="invalid-feedback">{{ form.errors.password }}</div></div>
                <div class="row g-3">
                    <div class="col-8"><label class="form-label" for="u-role">Role</label>
                        <select id="u-role" v-model="form.role" class="form-select"><option value="user">User</option><option value="admin">Admin</option></select></div>
                    <div class="col-4"><label class="form-label" for="u-color">Map colour</label>
                        <input id="u-color" v-model="form.color" type="color" class="form-control form-control-color w-100" /></div>
                </div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="show = false">Cancel</button>
                <button class="btn btn-primary" form="user-form" :disabled="form.processing">{{ editing ? 'Save changes' : 'Create user' }}</button>
            </template>
        </Modal>
    </AdminLayout>
</template>

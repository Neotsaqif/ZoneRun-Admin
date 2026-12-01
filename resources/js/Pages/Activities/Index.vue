<script setup>
import { reactive, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { dur, km, pace, when } from '../../format';

const props = defineProps({ activities: Object, filters: Object });

const f = reactive({ search: props.filters.search ?? '', validation: props.filters.validation ?? '' });
let timer;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => router.get('/admin/activities', { ...f }, { preserveState: true, replace: true }), 300);
});
</script>

<template>
    <AdminLayout title="Activities">
        <div class="zr-card">
            <div class="zr-card-body d-flex flex-wrap gap-2">
                <input v-model="f.search" type="search" class="form-control" style="max-width:280px" placeholder="Search by runner" aria-label="Search by runner" />
                <select v-model="f.validation" class="form-select" style="max-width:180px" aria-label="Validation status">
                    <option value="">Any validation</option>
                    <option value="pending">Pending</option><option value="valid">Valid</option>
                    <option value="flagged">Flagged</option><option value="rejected">Rejected</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="table zr-table">
                    <thead><tr><th>Runner</th><th>Started</th><th class="text-end">Distance</th><th class="text-end">Time</th><th class="text-end">Pace</th><th>Validation</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="a in activities.data" :key="a.id">
                            <td><span class="zr-dot" :style="{ background: a.color }"></span>{{ a.user }}</td>
                            <td>{{ when(a.started_at) }}</td>
                            <td class="text-end">{{ km(a.distance) }}</td>
                            <td class="text-end">{{ dur(a.duration) }}</td>
                            <td class="text-end">{{ pace(a.pace) }}</td>
                            <td><StatusBadge :status="a.validation_status" /></td>
                            <td class="text-end"><Link :href="`/admin/activities/${a.id}`" class="btn btn-sm btn-outline-secondary">Inspect</Link></td>
                        </tr>
                        <tr v-if="!activities.data.length"><td colspan="7" class="text-center zr-muted py-4">No runs match these filters.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="activities.links" />
        </div>
    </AdminLayout>
</template>

<script setup>
import { reactive, watchEffect } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import Pagination from '../../Components/Pagination.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { label, when } from '../../format';

const props = defineProps({ reports: Object, status: String });
const tabs = [['open', 'Open'], ['actioned', 'Actioned'], ['dismissed', 'Dismissed']];

// per-report draft note and ban toggle
const draft = reactive({});
watchEffect(() => props.reports.data.forEach((r) => { draft[r.id] ??= { note: '', ban: false }; }));
const d = (id) => draft[id];

// Admin accounts cannot be banned. The server enforces this too.
const canBan = (r) => r.reported_id && !r.reported_banned && !r.reported_admin;

function resolve(r, status) {
    router.patch(`/admin/reports/${r.id}`, { status, admin_note: d(r.id).note, ban_user: status === 'actioned' && d(r.id).ban }, { preserveScroll: true });
}
</script>

<template>
    <AdminLayout title="Reports">
        <div class="mb-3 zr-tabs">
            <Link v-for="[k, l] in tabs" :key="k" :href="`/admin/reports?status=${k}`" :class="{ active: status === k }">{{ l }}</Link>
        </div>

        <div v-for="r in reports.data" :key="r.id" class="zr-card mb-3">
            <div class="zr-card-head">
                <h2>{{ label(r.type) }}: {{ r.reported }}</h2>
                <StatusBadge :status="status" />
            </div>
            <div class="zr-card-body">
                <p class="mb-2">{{ r.details || 'No details given.' }}</p>
                <div class="small zr-muted mb-3">
                    Reported by {{ r.reporter }} · {{ when(r.created_at) }}
                    <template v-if="r.activity_id"> · <Link :href="`/admin/activities/${r.activity_id}`">Open run</Link></template>
                    <template v-if="r.reported_banned"> · already banned</template>
                    <template v-if="r.reported_admin"> · admin account</template>
                </div>

                <template v-if="status === 'open'">
                    <input v-model="d(r.id).note" class="form-control mb-2" placeholder="Note for the record (optional)" :aria-label="`Note for report ${r.id}`" />
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="form-check me-auto" v-if="canBan(r)">
                            <input :id="`ban-${r.id}`" v-model="d(r.id).ban" type="checkbox" class="form-check-input" />
                            <label :for="`ban-${r.id}`" class="form-check-label">Also ban {{ r.reported }}</label>
                        </div>
                        <button class="btn btn-outline-secondary ms-auto" @click="resolve(r, 'dismissed')">Dismiss</button>
                        <button class="btn btn-primary" @click="resolve(r, 'actioned')">Take action</button>
                    </div>
                </template>
                <div v-else-if="r.admin_note" class="small"><strong>Admin note:</strong> {{ r.admin_note }}</div>
            </div>
        </div>
        <div v-if="!reports.data.length" class="zr-card zr-card-body zr-muted">No {{ status }} reports.</div>
        <Pagination :links="reports.links" />
    </AdminLayout>
</template>

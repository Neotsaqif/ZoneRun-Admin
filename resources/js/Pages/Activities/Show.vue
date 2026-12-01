<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';
import MapView from '../../Components/MapView.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { area, dur, km, num, pace, when } from '../../format';

const props = defineProps({ activity: Object, route: Array, checks: Array, claims: Array });

const form = useForm({
    validation_status: props.activity.validation_status === 'pending' ? 'valid' : props.activity.validation_status,
    flag_reason: props.activity.flag_reason ?? '',
});
const save = () => form.patch(`/admin/activities/${props.activity.id}/validation`, { preserveScroll: true });
</script>

<template>
    <AdminLayout :title="`Run by ${activity.user.name}`">
        <template #actions><Link href="/admin/activities" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> All activities</Link></template>

        <div class="row g-3">
            <div class="col-lg-8">
                <MapView :route="route" height="420px" />
                <div class="zr-card mt-3">
                    <div class="row g-0 text-center">
                        <div class="col-6 col-md-3 p-3"><div class="zr-figure">{{ km(activity.distance) }}</div><div class="small zr-muted">Distance</div></div>
                        <div class="col-6 col-md-3 p-3"><div class="zr-figure">{{ dur(activity.duration) }}</div><div class="small zr-muted">Time</div></div>
                        <div class="col-6 col-md-3 p-3"><div class="zr-figure">{{ pace(activity.pace) }}</div><div class="small zr-muted">Pace</div></div>
                        <div class="col-6 col-md-3 p-3"><div class="zr-figure">{{ num(activity.steps) }}</div><div class="small zr-muted">Steps (estimate)</div></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 d-flex flex-column gap-3">
                <div class="zr-card">
                    <div class="zr-card-head"><h2>Anti-cheat checks</h2></div>
                    <div v-for="c in checks" :key="c.label" class="zr-row">
                        <i class="bi fs-5" :class="c.ok ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger'"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ c.label }}</div>
                            <div class="small zr-muted">{{ c.value }} · limit {{ c.limit }}</div>
                        </div>
                    </div>
                </div>

                <div class="zr-card">
                    <div class="zr-card-head"><h2>Validation</h2><StatusBadge :status="activity.validation_status" /></div>
                    <form class="zr-card-body" @submit.prevent="save">
                        <div class="small zr-muted mb-2">{{ activity.user.name }} · {{ when(activity.started_at) }}</div>
                        <label class="form-label" for="v-status">Decision</label>
                        <select id="v-status" v-model="form.validation_status" class="form-select mb-3">
                            <option value="valid">Valid</option><option value="flagged">Flagged</option><option value="rejected">Rejected</option>
                        </select>
                        <label class="form-label" for="v-reason">Reason</label>
                        <input id="v-reason" v-model="form.flag_reason" class="form-control mb-3" placeholder="Shown to other admins" :disabled="form.validation_status === 'valid'" />
                        <button class="btn btn-primary w-100" :disabled="form.processing">Save decision</button>
                    </form>
                </div>

                <div v-if="claims.length" class="zr-card">
                    <div class="zr-card-head"><h2>Claims from this run</h2></div>
                    <div v-for="c in claims" :key="c.id" class="zr-row">
                        <div class="flex-grow-1">{{ area(c.area) }}</div><StatusBadge :status="c.status" />
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

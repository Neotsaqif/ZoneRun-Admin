<script setup>
import { useForm } from '@inertiajs/vue3';
import AdminLayout from '../../Layouts/AdminLayout.vue';

const props = defineProps({ settings: Object });
const form = useForm({ ...props.settings });

// open = still a proposal in the PRD, not a final decision
const fields = [
    { key: 'min_claim_area', label: 'Minimum claimable area', unit: 'm²', hint: 'Loops smaller than this are rejected.', open: true },
    { key: 'auto_close_distance', label: 'Auto-close distance', unit: 'm', hint: 'A loop closes if the finish is this close to the start.', open: true },
    { key: 'max_speed_kmh', label: 'Maximum plausible speed', unit: 'km/h', hint: 'Runs faster than this are flagged.', open: true },
    { key: 'max_jump_m', label: 'Maximum gap between GPS points', unit: 'm', hint: 'Bigger jumps look like teleporting.', open: true },
    { key: 'min_gps_accuracy', label: 'Worst accepted GPS accuracy', unit: 'm', hint: 'Points with a larger error count as low quality.', open: true },
    { key: 'route_delay_minutes', label: 'Delay before others see a route', unit: 'min', hint: 'Privacy: nobody sees live positions.', open: false },
    { key: 'territory_decay_days', label: 'Territory decay', unit: 'days', hint: 'Unused territory turns neutral after this long.', open: true },
];
const save = () => form.put('/admin/settings', { preserveScroll: true });
</script>

<template>
    <AdminLayout title="Settings">
        <form class="zr-card" style="max-width:720px" @submit.prevent="save">
            <div class="zr-card-head"><h2>Claim and anti-cheat rules</h2></div>
            <div v-for="f in fields" :key="f.key" class="zr-row align-items-start">
                <div class="flex-grow-1">
                    <label :for="f.key" class="fw-semibold">{{ f.label }}</label>
                    <span v-if="f.open" class="zr-pill wait ms-2">Proposed</span>
                    <div class="small zr-muted">{{ f.hint }}</div>
                    <div v-if="form.errors[f.key]" class="small text-danger">{{ form.errors[f.key] }}</div>
                </div>
                <div class="input-group" style="width:150px">
                    <input :id="f.key" v-model="form[f.key]" type="number" step="any" class="form-control" />
                    <span class="input-group-text">{{ f.unit }}</span>
                </div>
            </div>
            <div class="zr-card-body text-end"><button class="btn btn-primary" :disabled="form.processing">Save settings</button></div>
        </form>
    </AdminLayout>
</template>

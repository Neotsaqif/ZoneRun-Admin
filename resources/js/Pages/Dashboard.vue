<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AdminLayout from '../Layouts/AdminLayout.vue';
import { area, km, label, num, when } from '../format';

const props = defineProps({ stats: Object, chart: Array, top: Array, queue: Object });

const max = computed(() => Math.max(1, ...props.chart.map((d) => d.count)));
const topMax = computed(() => Math.max(1, ...props.top.map((u) => u.area)));
</script>

<template>
    <AdminLayout title="Dashboard">
        <!-- Review queue comes first: it's the admin's daily job -->
        <div class="row g-3 mb-3">
            <div class="col-lg-6">
                <div class="zr-card zr-queue h-100">
                    <div class="zr-card-head">
                        <h2>Claims waiting for review</h2>
                        <Link href="/admin/claims" class="small">Open queue</Link>
                    </div>
                    <div v-if="!queue.claims.length" class="zr-card-body zr-muted">Nothing waiting. New flagged claims will show up here.</div>
                    <div v-for="c in queue.claims" :key="c.id" class="zr-row">
                        <span class="zr-dot" :style="{ background: c.color }"></span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ c.user }} · {{ area(c.area) }}</div>
                            <div class="small zr-muted">{{ c.reason || 'No reason recorded' }}</div>
                        </div>
                        <div class="small zr-muted">{{ when(c.created_at) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="zr-card zr-queue h-100">
                    <div class="zr-card-head">
                        <h2>Open reports</h2>
                        <Link href="/admin/reports" class="small">Open reports</Link>
                    </div>
                    <div v-if="!queue.reports.length" class="zr-card-body zr-muted">No open reports.</div>
                    <div v-for="r in queue.reports" :key="r.id" class="zr-row">
                        <div class="flex-grow-1">
                            <div class="fw-semibold">{{ label(r.type) }} · {{ r.reported }}</div>
                        </div>
                        <div class="small zr-muted">{{ when(r.created_at) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-lg-3"><div class="zr-card zr-card-body"><div class="zr-figure">{{ num(stats.runners) }}</div><div class="zr-muted small">Runners · {{ stats.new_runners }} new this week</div></div></div>
            <div class="col-6 col-lg-3"><div class="zr-card zr-card-body"><div class="zr-figure">{{ num(stats.runs_today) }}</div><div class="zr-muted small">Runs today</div></div></div>
            <div class="col-6 col-lg-3"><div class="zr-card zr-card-body"><div class="zr-figure">{{ km(stats.distance_week) }}</div><div class="zr-muted small">Run in the last 7 days</div></div></div>
            <div class="col-6 col-lg-3"><div class="zr-card zr-card-body"><div class="zr-figure">{{ area(stats.total_area) }}</div><div class="zr-muted small">Claimed · {{ stats.territories }} territories</div></div></div>
        </div>

        <div class="row g-3">
            <div class="col-lg-7">
                <div class="zr-card h-100">
                    <div class="zr-card-head"><h2>Runs per day, last 14 days</h2></div>
                    <div class="zr-card-body">
                        <svg viewBox="0 0 420 150" class="w-100" role="img" aria-label="Bar chart of runs per day">
                            <g v-for="(d, i) in chart" :key="i">
                                <rect :x="i * 30 + 6" :y="110 - (d.count / max) * 95" width="18" :height="Math.max((d.count / max) * 95, 1)" rx="3" fill="#2C5A47" />
                                <text :x="i * 30 + 15" :y="105 - (d.count / max) * 95" text-anchor="middle" font-size="9" fill="#5d6b63">{{ d.count || '' }}</text>
                                <text v-if="i % 2 === 0" :x="i * 30 + 15" y="130" text-anchor="middle" font-size="8" fill="#5d6b63">{{ d.label }}</text>
                            </g>
                        </svg>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="zr-card h-100">
                    <div class="zr-card-head"><h2>Biggest territories</h2><Link href="/admin/territories" class="small">View map</Link></div>
                    <div v-for="u in top" :key="u.id" class="zr-row">
                        <span class="zr-dot" :style="{ background: u.color }"></span>
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between"><span class="fw-semibold">{{ u.name }}</span><span class="small">{{ area(u.area) }}</span></div>
                            <div style="height:6px;background:#e6ece1;border-radius:3px" class="mt-1"><div :style="{ width: (u.area / topMax) * 100 + '%', background: u.color, height: '6px', borderRadius: '3px' }"></div></div>
                        </div>
                    </div>
                    <div v-if="!top.length" class="zr-card-body zr-muted">No territories yet.</div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

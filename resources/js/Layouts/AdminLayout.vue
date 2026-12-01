<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';

defineProps({ title: String });

const page = usePage();
const open = ref(false);

const nav = [
    { label: 'Dashboard', href: '/admin', icon: 'bi-speedometer2', exact: true },
    { label: 'Users', href: '/admin/users', icon: 'bi-people' },
    { label: 'Activities', href: '/admin/activities', icon: 'bi-geo-alt' },
    { label: 'Territories', href: '/admin/territories', icon: 'bi-map' },
    { label: 'Claim review', href: '/admin/claims', icon: 'bi-patch-check', badge: 'claims' },
    { label: 'Reports', href: '/admin/reports', icon: 'bi-flag', badge: 'reports' },
    { label: 'Settings', href: '/admin/settings', icon: 'bi-sliders' },
];

const path = computed(() => page.url.split('?')[0]);
const isActive = (i) => (i.exact ? path.value === i.href : path.value.startsWith(i.href));
const badges = computed(() => page.props.badges || {});
const flash = computed(() => page.props.flash || {});
const logout = () => router.post('/admin/logout');
</script>

<template>
    <Head :title="title" />
    <div class="zr-shell">
        <aside class="zr-side" :class="{ open }">
            <div class="zr-brand zr-display"><i></i> ZoneRun</div>
            <nav class="zr-nav" aria-label="Main">
                <Link v-for="i in nav" :key="i.href" :href="i.href" :class="{ active: isActive(i) }" @click="open = false">
                    <i class="bi" :class="i.icon"></i> {{ i.label }}
                    <span v-if="i.badge && badges[i.badge]" class="badge rounded-pill">{{ badges[i.badge] }}</span>
                </Link>
            </nav>
            <div class="zr-side-foot">
                <div class="text-white">{{ $page.props.auth?.name }}</div>
                <div class="mb-2" style="opacity:.75">{{ $page.props.auth?.email }}</div>
                <button type="button" @click="logout"><i class="bi bi-box-arrow-left me-1"></i> Sign out</button>
            </div>
        </aside>

        <main class="zr-main">
            <div class="zr-topbar">
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-outline-secondary zr-menu-btn" type="button" aria-label="Open menu" @click="open = !open">
                        <i class="bi bi-list"></i>
                    </button>
                    <h1>{{ title }}</h1>
                </div>
                <div><slot name="actions" /></div>
            </div>

            <div v-if="flash.success" class="alert alert-success py-2" role="status">{{ flash.success }}</div>
            <div v-if="flash.error" class="alert alert-danger py-2" role="alert">{{ flash.error }}</div>

            <slot />
        </main>
    </div>
</template>

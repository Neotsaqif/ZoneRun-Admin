<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ links: Array });
</script>

<template>
    <nav v-if="links && links.length > 3" aria-label="Pages" class="d-flex justify-content-center py-3">
        <ul class="pagination pagination-sm mb-0">
            <li v-for="(l, i) in links" :key="i" class="page-item" :class="{ active: l.active, disabled: !l.url }">
                <Link v-if="l.url" class="page-link" :href="l.url" preserve-scroll v-html="l.label" />
                <span v-else class="page-link" v-html="l.label"></span>
            </li>
        </ul>
    </nav>
</template>

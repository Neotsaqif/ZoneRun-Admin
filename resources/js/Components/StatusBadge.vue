<script setup>
import { computed } from 'vue';
import { label } from '../format';

const props = defineProps({ status: String });
const tone = computed(() => ({
    valid: 'ok', accepted: 'ok', completed: 'ok', actioned: 'ok', active: 'ok',
    pending: 'wait', open: 'wait', recording: 'wait',
    flagged: 'bad', rejected: 'bad', banned: 'bad',
    dismissed: 'off', admin: 'off', user: 'off',
}[props.status] ?? 'off'));
</script>

<template>
    <span class="zr-pill" :class="tone">{{ label(status) }}</span>
</template>

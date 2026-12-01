<script setup>
defineProps({ show: Boolean, title: String, wide: Boolean });
defineEmits(['close']);
</script>

<template>
    <div v-if="show">
        <div class="modal-backdrop fade show"></div>
        <div class="modal d-block" tabindex="-1" role="dialog" aria-modal="true" @click.self="$emit('close')" @keydown.esc="$emit('close')">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" :class="{ 'modal-lg': wide }">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5">{{ title }}</h2>
                        <button type="button" class="btn-close" aria-label="Close" @click="$emit('close')"></button>
                    </div>
                    <div class="modal-body"><slot /></div>
                    <div v-if="$slots.footer" class="modal-footer"><slot name="footer" /></div>
                </div>
            </div>
        </div>
    </div>
</template>

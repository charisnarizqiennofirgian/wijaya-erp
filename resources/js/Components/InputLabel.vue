<script setup>
defineProps({ value: { type: String } });
</script>

<template>
    <label class="block text-xs font-semibold text-wap-text uppercase tracking-wide">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
